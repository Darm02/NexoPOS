# Abre la tienda en su propia ventana (acceso directo "Kumbre").
. (Join-Path $PSScriptRoot 'comun.ps1')
$puerto = [int](Leer-Ajustes)['PUERTO']
if (-not (Puerto-Abierto $puerto)) {
    Arrancar-Servicios
    Esperar-Puerto $puerto
}
$direccion = "http://localhost:$puerto"
$edge = @("${env:ProgramFiles(x86)}\Microsoft\Edge\Application\msedge.exe", "$env:ProgramFiles\Microsoft\Edge\Application\msedge.exe") |
    Where-Object { Test-Path $_ } | Select-Object -First 1
if ($edge) { Start-Process $edge "--app=$direccion" } else { Start-Process $direccion }
