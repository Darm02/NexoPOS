# Instala la tienda en este computador. Requiere Docker Desktop abierto.
#   powershell -ExecutionPolicy Bypass -File .\instalar.ps1
#   -Demo    carga 30 prendas de ejemplo (para probar, no para la tienda real)
#   -Puerto  otro puerto, si el 8000 está ocupado
param([switch]$Demo, [int]$Puerto = 8000)
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

function Nueva-Clave([int]$largo) {
    $bytes = New-Object byte[] $largo
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    -join ($bytes | ForEach-Object { $_.ToString('x2') })
}

if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
    throw 'No se encontró Docker. Instale Docker Desktop (ver LEEME-WINDOWS.md).'
}
cmd /c 'docker info >nul 2>&1'
if ($LASTEXITCODE -ne 0) { throw 'Docker Desktop no está en ejecución. Ábralo, espere a que diga "Engine running" y vuelva a intentar.' }

# Si ya existe .env se conserva: la base de datos quedó creada con esas claves.
if (-not (Test-Path .env)) {
    $lineas = @(
        "DB_PASSWORD=$(Nueva-Clave 16)",
        "DB_ROOT_PASSWORD=$(Nueva-Clave 16)",
        "ADMIN_PASSWORD=$(Nueva-Clave 6)",
        "KUMBRE_PUERTO=$Puerto",
        "KUMBRE_DEMO=$([int]$Demo.IsPresent)"
    )
    [IO.File]::WriteAllLines((Join-Path $PSScriptRoot '.env'), $lineas)
}
$config = @{}
Get-Content .env | ForEach-Object { $k, $v = $_ -split '=', 2; if ($k) { $config[$k] = $v } }
$direccion = "http://localhost:$($config['KUMBRE_PUERTO'])"

Write-Host 'Construyendo e iniciando. La primera vez tarda varios minutos...'
docker compose up -d --build --wait --wait-timeout 900
if ($LASTEXITCODE -ne 0) { throw 'La tienda no arrancó. Revise: docker compose logs app' }

# Acceso directo en el escritorio, como ventana propia (sin barra de direcciones).
$escritorio = [Environment]::GetFolderPath('Desktop')
$edge = @("${env:ProgramFiles(x86)}\Microsoft\Edge\Application\msedge.exe", "$env:ProgramFiles\Microsoft\Edge\Application\msedge.exe") |
    Where-Object { Test-Path $_ } | Select-Object -First 1
if ($edge) {
    $acceso = (New-Object -ComObject WScript.Shell).CreateShortcut((Join-Path $escritorio 'Kumbre.lnk'))
    $acceso.TargetPath = $edge
    $acceso.Arguments = "--app=$direccion"
    $acceso.IconLocation = Join-Path $PSScriptRoot 'branding\kumbre.ico'
    $acceso.Save()
} else {
    Set-Content (Join-Path $escritorio 'Kumbre.url') "[InternetShortcut]`r`nURL=$direccion"
}

# Respaldo diario. Si el equipo estaba apagado, se hace al encenderlo.
$accion = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File `"$PSScriptRoot\respaldo.ps1`""
$hora = New-ScheduledTaskTrigger -Daily -At '13:00'
$opciones = New-ScheduledTaskSettingsSet -StartWhenAvailable
Register-ScheduledTask -TaskName 'Respaldo Kumbre' -Action $accion -Trigger $hora -Settings $opciones -Force | Out-Null

Write-Host ''
Write-Host "Listo: $direccion"
Write-Host 'Usuario: admin'
Write-Host "Clave:   $($config['ADMIN_PASSWORD'])   (anótela; también queda en kumbre\.env)"
