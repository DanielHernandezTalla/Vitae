<#
    Vitae · Corre todos los scripts SQL en orden sobre una base (VITAE para la app, VITAE_TEST para los tests).

        .\database\sql\instalar.ps1 -BD VITAE -Correo tu@correo.com -Hash '$2y$12$...'
        .\database\sql\instalar.ps1 -BD VITAE_TEST

    - 01_VITAE_estructura crea la base solo si no existe (si ya existe, se salta).
    - Los demás scripts son repetibles: solo agregan lo que falte.
    - El hash se genera con: php -r "echo password_hash('LA_CONTRASEÑA', PASSWORD_BCRYPT), PHP_EOL;"
      Va entre comillas simples para que PowerShell no toque los $.
#>
param(
    [string] $BD = 'VITAE',
    [string] $Servidor = 'DANIELHT',
    [string] $Correo = '',
    [string] $Hash = ''
)

$ErrorActionPreference = 'Stop'
$raiz = Resolve-Path (Join-Path $PSScriptRoot '..\..')

# Orden: base de la plataforma y luego los módulos de Vitae (Finanzas al final por sus llaves)
$scripts = @(
    'database\sql\01_VITAE_estructura.sql',
    'database\sql\02_VITAE_datos_iniciales.sql',
    'database\sql\03_VITAE_usuarios.sql',
    'database\sql\04_VITAE_diseno_hibrido.sql',
    'database\sql\05_VITAE_llaves_acceso.sql',
    'database\sql\06_VITAE_avisos.sql',
    'database\sql\07_VITAE_permiso_contrasena.sql'
)
foreach ($modulo in 'Tareas', 'Rutina', 'Semana', 'Diario', 'Finanzas', 'Metas') {
    $carpeta = Join-Path $raiz "Modules\$modulo\database\sql"
    if (Test-Path $carpeta) {
        Get-ChildItem $carpeta -Filter '*.sql' | Sort-Object Name | ForEach-Object {
            $scripts += $_.FullName.Substring($raiz.Path.Length + 1)
        }
    }
}

$existe = (sqlcmd -S $Servidor -E -h -1 -W -Q "SET NOCOUNT ON; SELECT CASE WHEN DB_ID(N'$BD') IS NULL THEN 0 ELSE 1 END") -join ''
$temporal = Join-Path ([IO.Path]::GetTempPath()) "vitae-sql-$PID.sql"

try {
    foreach ($script in $scripts) {
        if ($script -like '*01_VITAE_estructura.sql' -and $existe.Trim() -eq '1') {
            Write-Host "[$BD] $script  (la base ya existe, se salta)" -ForegroundColor DarkGray
            continue
        }

        # Los :setvar del archivo ganan sobre sqlcmd -v, así que se reescriben aquí
        $texto = Get-Content (Join-Path $raiz $script) -Raw -Encoding UTF8
        $texto = $texto -replace '(?m)^:setvar BD .*$', ":setvar BD $BD"
        $texto = $texto -replace '(?m)^:setvar ADMIN_CORREO .*$', ":setvar ADMIN_CORREO `"$Correo`""
        $texto = $texto -replace '(?m)^:setvar ADMIN_HASH .*$', ":setvar ADMIN_HASH `"$Hash`""
        [IO.File]::WriteAllText($temporal, $texto, (New-Object Text.UTF8Encoding $false))

        Write-Host "[$BD] $script" -ForegroundColor Cyan
        sqlcmd -S $Servidor -E -b -f 65001 -I -i $temporal
        if ($LASTEXITCODE -ne 0) { throw "Falló $script (código $LASTEXITCODE). No se corrió lo que sigue." }
    }
    Write-Host "[$BD] Listo. Después: php artisan permission:cache-reset" -ForegroundColor Green
}
finally {
    Remove-Item $temporal -ErrorAction SilentlyContinue
}
