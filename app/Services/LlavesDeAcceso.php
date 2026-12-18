<?php

namespace App\Services;

use App\Models\Passkey;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use lbuchs\WebAuthn\WebAuthn;
use lbuchs\WebAuthn\WebAuthnException;

/**
 * Entrar con huella (WebAuthn / passkeys). El reto vive en la sesión un par de minutos; el navegador firma con la llave
 * privada que guarda el celular (detrás de la huella) y aquí se valida con la llave pública guardada.
 *   Registrar: opcionesRegistro() → navigator.credentials.create() → registrar()
 *   Entrar:    opcionesEntrada()  → navigator.credentials.get()    → validar() devuelve el usuario
 * Los binarios viajan en base64url en los dos sentidos.
 */
class LlavesDeAcceso
{
    private const RETO = 'llaves.reto';

    private const SEGUNDOS = 120;

    private function webauthn(Request $request): WebAuthn
    {
        $formatos = ['none', 'packed', 'android-key', 'android-safetynet', 'apple', 'fido-u2f', 'tpm'];

        return new WebAuthn(config('app.name', 'Vitae'), $request->getHost(), $formatos, true);
    }

    private function guardarReto(Request $request, WebAuthn $wa): void
    {
        $request->session()->put(self::RETO, ['reto' => base64_encode($wa->getChallenge()->getBinaryString()), 'hasta' => time() + self::SEGUNDOS]);
    }

    private function sacarReto(Request $request): string
    {
        $guardado = $request->session()->pull(self::RETO);
        if (! $guardado || ($guardado['hasta'] ?? 0) < time()) {
            throw ValidationException::withMessages(['llave' => 'Se acabó el tiempo. Inténtalo otra vez.']);
        }

        return base64_decode($guardado['reto']);
    }

    private static function bin(?string $base64url): string
    {
        $base64url = (string) $base64url;

        return (string) base64_decode(strtr($base64url, '-_', '+/').str_repeat('=', (4 - strlen($base64url) % 4) % 4));
    }

    private static function texto(string $binario): string
    {
        return rtrim(strtr(base64_encode($binario), '+/', '-_'), '=');
    }

    /** Opciones para crear la llave en este celular (excluye las que el usuario ya tiene). */
    public function opcionesRegistro(Request $request, User $usuario): object
    {
        $wa = $this->webauthn($request);
        $existentes = Passkey::deUsuario($usuario)->pluck('credential_id')->map(fn ($id) => self::bin($id))->all();
        $args = $wa->getCreateArgs(
            (string) $usuario->getKey(), $usuario->email, $usuario->name, self::SEGUNDOS, true, true, null, $existentes,
        );
        $args->publicKey->attestation = 'none';
        $this->guardarReto($request, $wa);

        return $args;
    }

    /** Valida la respuesta del celular y guarda la llave pública. */
    public function registrar(Request $request, User $usuario, array $datos, string $nombre): Passkey
    {
        $wa = $this->webauthn($request);
        try {
            $r = $wa->processCreate(self::bin($datos['clientDataJSON'] ?? ''), self::bin($datos['attestationObject'] ?? ''),
                $this->sacarReto($request), true, true, false, false);
        } catch (WebAuthnException $e) {
            report($e);
            throw ValidationException::withMessages(['llave' => 'No se pudo activar la huella en este celular. Inténtalo otra vez.']);
        }

        return Passkey::deUsuario($usuario)->create([
            'user_id' => $usuario->getKey(),
            'name' => $nombre,
            'credential_id' => self::texto($r->credentialId),
            'public_key' => $r->credentialPublicKey,
            'sign_count' => (int) $r->signatureCounter,
        ]);
    }

    /** Opciones para entrar: sin lista de llaves, el celular ofrece las que tenga guardadas para este sitio. */
    public function opcionesEntrada(Request $request): object
    {
        $wa = $this->webauthn($request);
        $args = $wa->getGetArgs([], self::SEGUNDOS, true, true, true, true, true, true);
        $this->guardarReto($request, $wa);

        return $args;
    }

    /** Valida la firma del celular y devuelve el usuario dueño de la llave (activo). */
    public function validar(Request $request, array $datos): User
    {
        $error = ValidationException::withMessages(['llave' => 'No reconocimos esta huella. Entra con tu contraseña.']);
        $reto = $this->sacarReto($request);
        $llave = Passkey::withoutGlobalScope('user')->where('credential_id', self::texto(self::bin($datos['id'] ?? '')))->first();
        $usuario = $llave ? User::where('id', $llave->user_id)->where('activo', 1)->first() : null;
        if (! $llave || ! $usuario) {
            throw $error;
        }

        $wa = $this->webauthn($request);
        try {
            $wa->processGet(self::bin($datos['clientDataJSON'] ?? ''), self::bin($datos['authenticatorData'] ?? ''),
                self::bin($datos['signature'] ?? ''), $llave->public_key, $reto, $llave->sign_count ?: null, true);
        } catch (WebAuthnException $e) {
            report($e);
            throw $error;
        }

        $llave->forceFill(['sign_count' => (int) ($wa->getSignatureCounter() ?? $llave->sign_count), 'last_used_at' => now()])->save();

        return $usuario;
    }
}
