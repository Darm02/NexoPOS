# Reemplaza los datos actuales por los de un respaldo. Antes guarda una copia de los actuales.
#   powershell -ExecutionPolicy Bypass -File .\restaurar.ps1 "C:\ruta\kumbre-2027-01-31-130000.zip"
param([Parameter(Mandatory)][string]$Archivo, [switch]$SinPreguntar)
. (Join-Path $PSScriptRoot 'comun.ps1')
$Archivo = (Resolve-Path $Archivo).Path

if (-not $SinPreguntar) {
    $respuesta = Read-Host "Se reemplazarán las ventas y prendas actuales por las de $Archivo. Escriba SI para continuar"
    if ($respuesta -ne 'SI') { Write-Host 'Cancelado.'; return }
}

$temporal = Join-Path ([IO.Path]::GetTempPath()) ("kumbre-" + [Guid]::NewGuid())
try {
    Expand-Archive $Archivo -DestinationPath $temporal
    foreach ($nombre in 'base.sql', 'archivos', 'entorno.env') {
        if (-not (Test-Path (Join-Path $temporal $nombre))) { throw "El respaldo no trae $nombre." }
    }
    & (Join-Path $Raiz 'respaldo.ps1') -Destino (Join-Path ([Environment]::GetFolderPath('MyDocuments')) 'Respaldos Kumbre\antes-de-restaurar')
    Detener-Servicios
    Iniciar-Base | Out-Null
    try {
        Cliente-Base 'mariadb.exe' -e "source $((Join-Path $temporal 'base.sql').Replace('\', '/'))"
        $fotos = Join-Path $App 'storage\app'
        Remove-Item -Recurse -Force $fotos
        Copy-Item (Join-Path $temporal 'archivos') $fotos -Recurse
        # La clave de la aplicación del respaldo; lo demás es propio de este equipo.
        $clave = Get-Content (Join-Path $temporal 'entorno.env') | Where-Object { $_ -like 'APP_KEY=*' }
        $envApp = Join-Path $App '.env'
        Escribir-Lineas $envApp (Get-Content $envApp | ForEach-Object { if ($_ -like 'APP_KEY=*') { $clave } else { $_ } })
        Set-Location $App
        & $Php artisan cache:clear
        if ($LASTEXITCODE -ne 0) { throw 'No se pudo limpiar la caché.' }
    } finally {
        Set-Location $Raiz
        Detener-Base
    }
    Arrancar-Servicios
    Write-Host 'Datos restaurados.'
} finally {
    if (Test-Path $temporal) { Remove-Item -Recurse -Force $temporal }
}
