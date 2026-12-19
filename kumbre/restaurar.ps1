# Reemplaza los datos actuales por los de un respaldo.
#   powershell -ExecutionPolicy Bypass -File .\restaurar.ps1 "C:\ruta\kumbre-2027-01-31-1300.zip"
param([Parameter(Mandatory)][string]$Archivo, [switch]$SinPreguntar)
$ErrorActionPreference = 'Stop'
$Archivo = (Resolve-Path $Archivo).Path
Set-Location $PSScriptRoot

function Compose {
    docker compose @args
    if ($LASTEXITCODE -ne 0) { throw "Falló: docker compose $args" }
}

if (-not $SinPreguntar) {
    $respuesta = Read-Host "Se borrarán las ventas y prendas actuales y se cargará $Archivo. Escriba SI para continuar"
    if ($respuesta -ne 'SI') { Write-Host 'Cancelado.'; return }
}

$temporal = Join-Path ([IO.Path]::GetTempPath()) ("kumbre-" + [Guid]::NewGuid())
try {
    Expand-Archive $Archivo -DestinationPath $temporal
    foreach ($nombre in 'base.sql.gz', 'archivos.tar.gz') {
        if (-not (Test-Path (Join-Path $temporal $nombre))) { throw "El respaldo no trae $nombre." }
    }
    Compose stop scheduler worker reverb
    Compose cp (Join-Path $temporal 'base.sql.gz') db:/tmp/base.sql.gz
    Compose cp (Join-Path $temporal 'archivos.tar.gz') app:/tmp/archivos.tar.gz
    Compose exec -T db sh -c 'gunzip -f /tmp/base.sql.gz && MYSQL_PWD=$MARIADB_ROOT_PASSWORD mariadb -uroot < /tmp/base.sql && rm -f /tmp/base.sql'
    Compose exec -T app sh -c 'tar xzf /tmp/archivos.tar.gz -C /var/www/html/storage && rm -f /tmp/archivos.tar.gz'
    Compose restart app
    Compose up -d --wait
    Write-Host 'Datos restaurados.'
} finally {
    if (Test-Path $temporal) { Remove-Item -Recurse -Force $temporal }
}
