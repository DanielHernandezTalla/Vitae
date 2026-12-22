<#
    Vitae · Corre todos los scripts de MySQL (carpetas mysql\) en orden sobre una base de MySQL 8 / MariaDB.
    Gemelo de instalar.ps1 (SQL Server).

        $env:MYSQL_PWD = '<contraseña del usuario de MySQL>'
        .\database\sql\instalar-mysql.ps1 -BD VITAE -Usuario root -Correo tu@correo.com -Hash '$2y$12$...'
        .\database\sql\instalar-mysql.ps1 -BD VITAE_TEST -Usuario root
        .\database\sql\instalar-mysql.ps1 -BD u552137685_vitae -Servidor srvXXX.hstgr.io -Usuario u552137685_vitae -SinCrearBase -Correo tu@correo.com -Hash '$2y$12$...'
        Remove-Item Env:MYSQL_PWD

    - La contraseña NO va como parámetro: el cliente mysql la lee de la variable de entorno MYSQL_PWD. Defínela
      en la misma ventana antes de correr el script y bórrala al terminar. Nunca se escribe en pantalla ni en disco.
    - 01_VITAE_estructura crea la base si no existe (CREATE DATABASE IF NOT EXISTS). Con -SinCrearBase (hosting
      compartido como Hostinger, donde la base se crea en el panel) se quita esa línea y solo se usa la base.
    - -SinFunciones quita las funciones afiliaciones / afiliaciones_user del 01 (la app no las usa; en hosting
      compartido con binlog pueden fallar por falta de privilegio SUPER).
    - Todos los scripts son repetibles: solo agregan lo que falte. Se detiene en el primer error.
    - El hash se genera con: php -r "echo password_hash('LA_CONTRASEÑA', PASSWORD_BCRYPT), PHP_EOL;"
      Va entre comillas simples para que PowerShell no toque los $.
#>
param(
    [string] $BD = 'VITAE',
    [string] $Servidor = 'localhost',
    [int]    $Puerto = 3306,
    [string] $Usuario = 'root',
    [string] $Correo = '',
    [string] $Hash = '',
    [switch] $SinCrearBase,
    [switch] $SinFunciones
)

$ErrorActionPreference = 'Stop'
$raiz = Resolve-Path (Join-Path $PSScriptRoot '..\..')

# Cliente de MySQL (el que trae MySQL Workbench); si no está, el que haya en el PATH
$mysql = 'C:\Program Files\MySQL\MySQL Workbench 8.0 CE\mysql.exe'
if (-not (Test-Path $mysql)) {
    $comando = Get-Command mysql -ErrorAction SilentlyContinue
    if ($null -eq $comando) { throw "No se encontró mysql.exe ($mysql ni en el PATH)." }
    $mysql = $comando.Source
}

if ($BD -notmatch '^[A-Za-z0-9_]+$') { throw "Nombre de base inválido: '$BD' (solo letras, números y _)." }
if ($null -eq $env:MYSQL_PWD) {
    throw 'Define la contraseña en la variable de entorno MYSQL_PWD antes de correr el script: $env:MYSQL_PWD = ''...'''
}
if ($Correo -ne '' -and $Hash -notlike '$2y$*') { throw 'El hash del administrador debe ser bcrypt (empieza con $2y$).' }

# Orden: base de la plataforma y luego los módulos de Vitae (Finanzas al final por sus llaves)
$scripts = @(
    'database\sql\mysql\01_VITAE_estructura.sql',
    'database\sql\mysql\02_VITAE_datos_iniciales.sql',
    'database\sql\mysql\03_VITAE_usuarios.sql',
    'database\sql\mysql\04_VITAE_diseno_hibrido.sql',
    'database\sql\mysql\05_VITAE_llaves_acceso.sql',
    'database\sql\mysql\06_VITAE_avisos.sql',
    'database\sql\mysql\07_VITAE_permiso_contrasena.sql'
)
foreach ($modulo in 'Tareas', 'Rutina', 'Semana', 'Diario', 'Finanzas', 'Metas') {
    $carpeta = Join-Path $raiz "Modules\$modulo\database\sql\mysql"
    if (Test-Path $carpeta) {
        Get-ChildItem $carpeta -Filter '*.sql' | Sort-Object Name | ForEach-Object {
            $scripts += $_.FullName.Substring($raiz.Path.Length + 1)
        }
    }
}

# Valor para una cadena de MySQL entre comillas simples; los $ se duplican porque -replace los interpreta
function ConvertTo-CadenaSql([string] $valor) {
    return $valor.Replace('\', '\\').Replace("'", "''").Replace('$', '$$')
}

$temporal = Join-Path ([IO.Path]::GetTempPath()) "vitae-mysql-$PID.sql"
$argumentos = @("--host=$Servidor", "--port=$Puerto", "--user=$Usuario", '--default-character-set=utf8mb4', '--batch')

try {
    foreach ($script in $scripts) {
        $texto = Get-Content (Join-Path $raiz $script) -Raw -Encoding UTF8

        # Nombre de la base: cada script lo trae fijo como VITAE
        $texto = $texto -replace '(?m)^USE VITAE;', "USE $BD;"
        if ($SinCrearBase) {
            $texto = $texto -replace '(?m)^CREATE DATABASE .*\r?\n', ''
        } else {
            $texto = $texto -replace '(?m)^CREATE DATABASE IF NOT EXISTS VITAE ', "CREATE DATABASE IF NOT EXISTS $BD "
        }
        if ($SinFunciones) {
            $texto = $texto -replace '(?s)-- =+ Funciones =+.*$', ''
        }
        $texto = $texto -replace "(?m)^SET @AdminCorreo := '';", ("SET @AdminCorreo := '" + (ConvertTo-CadenaSql $Correo) + "';")
        $texto = $texto -replace "(?m)^SET @AdminHash   := '';", ("SET @AdminHash   := '" + (ConvertTo-CadenaSql $Hash) + "';")
        [IO.File]::WriteAllText($temporal, $texto, (New-Object Text.UTF8Encoding $false))

        Write-Host "[$BD] $script" -ForegroundColor Cyan
        # El archivo entra por stdin tal cual (bytes UTF-8); sin --force, mysql se detiene en el primer error
        $proceso = Start-Process -FilePath $mysql -ArgumentList $argumentos -RedirectStandardInput $temporal `
            -NoNewWindow -Wait -PassThru
        if ($proceso.ExitCode -ne 0) { throw "Falló $script (código $($proceso.ExitCode)). No se corrió lo que sigue." }
    }
    Write-Host "[$BD] Listo. Después: php artisan permission:cache-reset" -ForegroundColor Green
}
finally {
    Remove-Item $temporal -ErrorAction SilentlyContinue
}
