# Guarda la base de datos y las fotos en Documentos\Respaldos Kumbre (quedan los últimos 14).
param([string]$Destino = (Join-Path ([Environment]::GetFolderPath('MyDocuments')) 'Respaldos Kumbre'))
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

function Compose {
    docker compose @args
    if ($LASTEXITCODE -ne 0) { throw "Falló: docker compose $args" }
}

New-Item -ItemType Directory -Force $Destino | Out-Null
$temporal = Join-Path ([IO.Path]::GetTempPath()) ("kumbre-" + [Guid]::NewGuid())
New-Item -ItemType Directory $temporal | Out-Null
try {
    # El volcado se arma dentro del contenedor: redirigirlo en PowerShell dañaría el archivo.
    Compose exec -T db sh -c 'MYSQL_PWD=$MARIADB_ROOT_PASSWORD mariadb-dump -uroot --single-transaction --routines --add-drop-database --databases nexopos > /tmp/base.sql && gzip -f /tmp/base.sql'
    Compose exec -T app tar czf /tmp/archivos.tar.gz -C /var/www/html/storage app
    Compose cp db:/tmp/base.sql.gz (Join-Path $temporal 'base.sql.gz')
    Compose cp app:/tmp/archivos.tar.gz (Join-Path $temporal 'archivos.tar.gz')
    Compose exec -T db rm -f /tmp/base.sql.gz
    Compose exec -T app rm -f /tmp/archivos.tar.gz

    $zip = Join-Path $Destino ("kumbre-{0:yyyy-MM-dd-HHmm}.zip" -f (Get-Date))
    Compress-Archive -Path (Join-Path $temporal '*') -DestinationPath $zip -Force
    Get-ChildItem $Destino -Filter 'kumbre-*.zip' | Sort-Object Name -Descending |
        Select-Object -Skip 14 | Remove-Item
    Write-Host "Respaldo guardado: $zip"
} finally {
    Remove-Item -Recurse -Force $temporal
}
