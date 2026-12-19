# Guarda la base de datos y las fotos en Documentos\Respaldos Kumbre (quedan los últimos 14).
param([string]$Destino = (Join-Path ([Environment]::GetFolderPath('MyDocuments')) 'Respaldos Kumbre'))
. (Join-Path $PSScriptRoot 'comun.ps1')

New-Item -ItemType Directory -Force $Destino, $Registros | Out-Null
$temporal = Join-Path ([IO.Path]::GetTempPath()) ("kumbre-" + [Guid]::NewGuid())
New-Item -ItemType Directory $temporal | Out-Null
$encendida = Puerto-Abierto $PuertoBase
try {
    if (-not $encendida) { Iniciar-Base | Out-Null }
    Cliente-Base 'mariadb-dump.exe' --single-transaction --routines --add-drop-database "--result-file=$(Join-Path $temporal 'base.sql')" --databases nexopos
    Copy-Item (Join-Path $App 'storage\app') (Join-Path $temporal 'archivos') -Recurse
    Copy-Item (Join-Path $App '.env') (Join-Path $temporal 'entorno.env')

    $zip = Join-Path $Destino ("kumbre-{0:yyyy-MM-dd-HHmmss}.zip" -f (Get-Date))
    Compress-Archive -Path (Join-Path $temporal '*') -DestinationPath $zip -Force
    Get-ChildItem $Destino -Filter 'kumbre-*.zip' | Sort-Object Name -Descending |
        Select-Object -Skip 14 | Remove-Item
    Write-Host "Respaldo guardado: $zip"
} finally {
    if (-not $encendida -and (Puerto-Abierto $PuertoBase)) { Detener-Base }
    Remove-Item -Recurse -Force $temporal
}
