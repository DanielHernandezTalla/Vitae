<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;

class ResetPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset requests
    | and uses a simple trait to include this behavior. You're free to
    | explore this trait and override any methods you wish to tweak.
    |
    */

    use ResetsPasswords;

    /**
     * Where to redirect users after resetting their password.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    protected function validator(array $data)
    {
        return Validator::make($data, [
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/[a-z]/',        // Al menos una letra minúscula
                'regex:/[A-Z]/',        // Al menos una letra mayúscula
                'regex:/[0-9]/',        // Al menos un número
                'regex:/[\W]/',         // Al menos un carácter especial
            ],
        ], [
            'password.required' => 'La contraseña es obligatoria.',
            'password.string' => 'La contraseña debe ser una cadena de caracteres.',
            'password.min' => 'La contraseña debe tener al menos :min caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.regex' => 'La contraseña debe contener al menos una letra minúscula, una letra mayúscula, un número y un carácter especial.',
        ]);
    }

    protected function reset(Request $request)
    {
        // Validar los datos
        $this->validator($request->all())->validate();

        // Buscar al usuario usando el token de restablecimiento
        $user = Password::getUser($request->only('email', 'token'));
        $password = $request->input('password');

        // Restablecer la contraseña del usuario
        $user->password = bcrypt($password);
        $user->save();

        // Redirigir o devolver una respuesta
        return redirect($this->redirectTo);
    }
}
