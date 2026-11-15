<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificación de Correo</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #f1f5f9;
            font-family: Arial, sans-serif;
        }
    </style>
</head>

<body>

    <table width="100%" cellpadding="0" cellspacing="0"
        style="background-color: #f1f5f9; margin-top: 20px; padding: 10px;">
        <tr>
            <td>
                <h3 style="color: #475569; text-align: center; margin: 0;">ERP MTISS</h3>
            </td>
        </tr>
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0"
                    style="background-color: #ffffff; padding: 40px; border-collapse: collapse;">
                    <tr>
                        <td>
                            <h4 style="color: #475569; font-size: 1rem; margin: 0;">¡Hola, {{ $name }}!</h4>
                            {{-- <h4 style="color: #475569; font-size: 1rem; margin: 0;">¡Hola, Daniel Hernandez!</h4> --}}
                            <p style="color: #475569; font-size: smaller;  margin-top: 20px;">
                                Por favor pulsa el siguiente botón para confirmar tu correo electrónico.
                            </p>

                            <table width="300px" cellpadding="0" cellspacing="0"
                                style="background-color: #334155; padding: 8px; border-collapse: collapse; margin: 0 auto;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $verificationUrl }}"
                                            style="font-size: smaller; color: white; text-decoration: none; text-align: center;">
                                            Confirmar correo electrónico
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="color: #475569; font-size: smaller;  margin-top: 20px;">
                                Una vez confirmado el correo electrónico, podrás iniciar sesión con el siguiente correo y
                                contraseña
                                <br>
                                Correo: <b>{{ $email }}</b>
                                <br>
                                Contraseña: <b>{{ $password }}</b>
                            </p>

                            <p style="color: #475569; font-size: smaller;  margin-top: 20px;">
                                Si no has creado ninguna cuenta, puedes ignorar o eliminar este e-mail.
                            </p>
                            <p style="color: #475569; font-size: smaller;">
                                Saludos, ERP MTISS
                            </p>
                            <br>
                            <hr>
                            <p style="margin-top: 20px;">
                                <a href="{{ $verificationUrl }}" {{-- <a href="#"  --}}
                                    style="font-size: smaller; font-weight: lighter; margin-top: 20px;">
                                    {{ $verificationUrl }}
                                </a>
                            </p>
                        </td>
                    </tr>
                </table>
                <p style="color: #94a3b8; font-size: smaller; text-align: center; margin-top: 20px;">
                    © {{ date('Y') }} ERP MTISS. Todos los derechos reservados
                </p>
            </td>
        </tr>
    </table>

</body>

</html>
