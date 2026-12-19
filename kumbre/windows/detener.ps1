# Cierra la tienda por completo (antes de mover o borrar la carpeta).
. (Join-Path $PSScriptRoot 'comun.ps1')
Detener-Servicios
Write-Host 'Tienda detenida.'
