<?php

namespace Tests\Feature;

use App\Models\Passkey;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Entrar con huella (llaves de acceso / WebAuthn). Un "celular" de prueba con una llave EC P-256 registra su llave
 * pública en Ajustes y luego firma el reto del login, como lo hace Android detrás de la huella.
 */
class HuellaTest extends TestCase
{
    use DatabaseTransactions;

    private \OpenSSLAsymmetricKey $privada;

    private string $credencial;

    private string $sitio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->privada = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $this->credencial = random_bytes(32);
        // El sitio (rpId) es el host de la petición; fuera de localhost el origen debe ser https
        $this->sitio = parse_url(config('app.url'), PHP_URL_HOST) ?: 'localhost';
    }

    // ---------- Celular de prueba ----------

    private static function b64(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    private static function bin(string $b64): string
    {
        return base64_decode(strtr($b64, '-_', '+/').str_repeat('=', (4 - strlen($b64) % 4) % 4));
    }

    /** CBOR mínimo: enteros, textos, bytes y mapas (lo que usan attestationObject y la llave COSE). */
    private static function cbor(mixed $v, bool $bytes = false): string
    {
        $cabeza = function (int $tipo, int $n): string {
            if ($n < 24) {
                return chr(($tipo << 5) | $n);
            }
            if ($n < 256) {
                return chr(($tipo << 5) | 24).chr($n);
            }

            return chr(($tipo << 5) | 25).pack('n', $n);
        };
        if (is_int($v)) {
            return $v >= 0 ? $cabeza(0, $v) : $cabeza(1, -1 - $v);
        }
        if (is_string($v)) {
            return $cabeza($bytes ? 2 : 3, strlen($v)).$v;
        }
        $salida = $cabeza(5, count($v));
        foreach ($v as $clave => [$valor, $esBytes]) {
            $salida .= self::cbor($clave).self::cbor($valor, $esBytes);
        }

        return $salida;
    }

    private function datosCliente(string $tipo, string $reto): string
    {
        return json_encode(['type' => $tipo, 'challenge' => $reto, 'origin' => ($this->sitio === 'localhost' ? 'http://' : 'https://').$this->sitio, 'crossOrigin' => false]);
    }

    private function crearLlave(array $opciones): array
    {
        $ec = openssl_pkey_get_details($this->privada)['ec'];
        $cose = self::cbor([1 => [2, false], 3 => [-7, false], -1 => [1, false], -2 => [str_pad($ec['x'], 32, "\0", STR_PAD_LEFT), true], -3 => [str_pad($ec['y'], 32, "\0", STR_PAD_LEFT), true]]);
        $datosAutenticador = hash('sha256', $this->sitio, true).chr(0x45).pack('N', 0)
            .str_repeat("\0", 16).pack('n', strlen($this->credencial)).$this->credencial.$cose;
        $atestacion = self::cbor(['fmt' => ['none', false], 'attStmt' => [[], false], 'authData' => [$datosAutenticador, true]]);

        return [
            'clientDataJSON' => self::b64($this->datosCliente('webauthn.create', $opciones['publicKey']['challenge'])),
            'attestationObject' => self::b64($atestacion),
        ];
    }

    private function firmar(array $opciones): array
    {
        $cliente = $this->datosCliente('webauthn.get', $opciones['publicKey']['challenge']);
        $datosAutenticador = hash('sha256', $this->sitio, true).chr(0x05).pack('N', 0);
        openssl_sign($datosAutenticador.hash('sha256', $cliente, true), $firma, $this->privada, OPENSSL_ALGO_SHA256);

        return [
            'id' => self::b64($this->credencial),
            'clientDataJSON' => self::b64($cliente),
            'authenticatorData' => self::b64($datosAutenticador),
            'signature' => self::b64($firma),
        ];
    }

    private function activarHuella($usuario): Passkey
    {
        $this->actingAs($usuario);
        $opciones = $this->postJson('/ajustes/huella/opciones')->assertOk()->json();
        $this->assertSame($this->sitio, $opciones['publicKey']['rp']['id']);
        $this->assertSame('required', $opciones['publicKey']['authenticatorSelection']['userVerification']);

        $this->postJson('/ajustes/huella', $this->crearLlave($opciones) + ['name' => 'Pixel de prueba'])
            ->assertCreated()->assertJsonPath('llave.nombre', 'Pixel de prueba');

        return Passkey::firstOrFail();
    }

    // ---------- Pruebas ----------

    #[Test]
    public function activar_la_huella_y_entrar_con_ella(): void
    {
        $usuario = $this->usuarioCon();
        $llave = $this->activarHuella($usuario);
        $this->assertSame(self::b64($this->credencial), $llave->credential_id);
        $this->get('/ajustes')->assertOk()->assertSee('Entrar con huella');

        auth()->logout();
        $this->flushSession();
        $opciones = $this->postJson('/huella/opciones')->assertOk()->json();
        $this->postJson('/huella/entrar', $this->firmar($opciones))->assertOk()->assertJsonStructure(['ir']);

        $this->assertAuthenticatedAs($usuario);
        $this->assertNotNull($llave->fresh()->last_used_at);
    }

    #[Test]
    public function una_firma_falsa_o_un_reto_usado_no_entran(): void
    {
        $this->activarHuella($this->usuarioCon());
        auth()->logout();
        $this->flushSession();

        // Firma con otra llave
        $opciones = $this->postJson('/huella/opciones')->json();
        $buena = $this->privada;
        $this->privada = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $this->postJson('/huella/entrar', $this->firmar($opciones))->assertUnprocessable()->assertJsonValidationErrors('llave');
        $this->assertGuest();

        // El reto se usa una sola vez
        $this->privada = $buena;
        $this->postJson('/huella/entrar', $this->firmar($opciones))->assertUnprocessable();
        $this->assertGuest();
    }

    #[Test]
    public function un_usuario_dado_de_baja_no_entra_con_huella(): void
    {
        $usuario = $this->usuarioCon();
        $this->activarHuella($usuario);
        auth()->logout();
        $this->flushSession();
        $usuario->forceFill(['activo' => 0])->save();

        $opciones = $this->postJson('/huella/opciones')->json();
        $this->postJson('/huella/entrar', $this->firmar($opciones))->assertUnprocessable();
        $this->assertGuest();
    }

    #[Test]
    public function solo_el_dueno_ve_y_quita_sus_llaves(): void
    {
        $llave = $this->activarHuella($this->usuarioCon());

        $this->actingAs($this->usuarioCon());
        $this->deleteJson("/ajustes/huella/{$llave->id}")->assertNotFound();
        $this->get('/ajustes')->assertOk()->assertDontSee('Pixel de prueba');

        $this->actingAs($llave->user);
        $this->deleteJson("/ajustes/huella/{$llave->id}")->assertOk();
        $this->assertDatabaseMissing('user_passkeys', ['id' => $llave->id]);
    }

    #[Test]
    public function el_login_trae_el_saludo_la_cuenta_recordada_y_la_huella(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('data-saludo', false)
            ->assertSee('Usar otra cuenta')
            ->assertSee('Entrar con huella')
            ->assertSee(route('huella.opciones'), false);
    }
}
