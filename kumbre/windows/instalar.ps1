# Instala la tienda en este computador. Se abre con Instalar.cmd.
#   -Demo    carga 30 prendas de ejemplo (para probar, no para la tienda real)
#   -Puerto  otro puerto, si el 8000 está ocupado
param([switch]$Demo, [int]$Puerto = 8000)
. (Join-Path $PSScriptRoot 'comun.ps1')

function Nueva-Clave([int]$largo) {
    $bytes = New-Object byte[] $largo
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    -join ($bytes | ForEach-Object { $_.ToString('x2') })
}
function Artisan {
    & $Php artisan @args
    if ($LASTEXITCODE -ne 0) { throw "Falló: php artisan $($args[0])" }
}

if (-not [Environment]::Is64BitOperatingSystem) { throw 'Se necesita Windows de 64 bits.' }
if ($Raiz -match '[^\x20-\x7e]') { throw "La ruta '$Raiz' tiene tildes o eñes. Mueva la carpeta a C:\Kumbre." }
Get-ChildItem $Raiz -Recurse -File -Include *.ps1, *.exe, *.dll | Unblock-File -ErrorAction SilentlyContinue

# Componente de Microsoft que necesitan PHP y MariaDB.
$vc = Get-ItemProperty 'HKLM:\SOFTWARE\Microsoft\VisualStudio\14.0\VC\Runtimes\x64' -ErrorAction SilentlyContinue
if (-not $vc -or $vc.Bld -lt 29000) {
    Write-Host 'Instalando Visual C++ de Microsoft (puede pedir permiso)...'
    $p = Start-Process (Join-Path $Raiz 'runtime\vc_redist.x64.exe') -ArgumentList '/install', '/quiet', '/norestart' -Wait -PassThru
    if (@(0, 1638, 3010) -notcontains $p.ExitCode) { throw "No se pudo instalar Visual C++ (código $($p.ExitCode))." }
}

Detener-Servicios
$ocupados = @($Puerto, $PuertoBase, $PuertoReverb) + $PuertosPhp | Where-Object { Puerto-Abierto $_ }
if ($ocupados) { throw "Puertos ocupados por otro programa: $($ocupados -join ', '). Si es el 8000, use: Instalar.cmd -Puerto 8010" }

New-Item -ItemType Directory -Force $Datos | Out-Null
$archivoAjustes = Join-Path $Datos 'ajustes.txt'
# Si ya existe se conserva: la base de datos quedó creada con esas claves.
if (-not (Test-Path $archivoAjustes)) {
    Escribir-Lineas $archivoAjustes @(
        "PUERTO=$Puerto", "DEMO=$([int]$Demo.IsPresent)",
        "CLAVE_ADMIN=$(Nueva-Clave 6)", "CLAVE_ROOT=$(Nueva-Clave 16)", "CLAVE_BASE=$(Nueva-Clave 16)")
}
$a = Leer-Ajustes
$direccion = "http://localhost:$($a['PUERTO'])"
Generar-Configuracion

foreach ($carpeta in 'app\public', 'framework\cache\data', 'framework\sessions', 'framework\views', 'logs') {
    $base = if ($carpeta -eq 'app\public') { 'storage\app\public' } else { "storage\$carpeta" }
    New-Item -ItemType Directory -Force (Join-Path $App $base) | Out-Null
}

$envApp = Join-Path $App '.env'
if (-not (Test-Path $envApp)) {
    $bytes = New-Object byte[] 32
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    Escribir-Lineas $envApp @(
        'APP_NAME="NexoPOS"', 'APP_ENV=production', "APP_KEY=base64:$([Convert]::ToBase64String($bytes))",
        'APP_DEBUG=false', 'LOG_CHANNEL=stack', 'LOG_LEVEL=warning',
        "APP_URL=$direccion", "SANCTUM_STATEFUL_DOMAINS=localhost:$($a['PUERTO']),127.0.0.1:$($a['PUERTO'])",
        'DB_CONNECTION=mysql', 'DB_HOST=127.0.0.1', "DB_PORT=$PuertoBase", 'DB_DATABASE=nexopos',
        'DB_USERNAME=nexopos', "DB_PASSWORD=$($a['CLAVE_BASE'])",
        'CACHE_DRIVER=file', 'CACHE_STORE=file', 'QUEUE_CONNECTION=database',
        'SESSION_DRIVER=file', 'SESSION_LIFETIME=480', 'SESSION_COOKIE=kumbre_session',
        'MAIL_MAILER=log', 'NS_ENV=production', 'TELESCOPE_ENABLED=false',
        'BROADCAST_DRIVER=reverb', "REVERB_APP_ID=$(Nueva-Clave 16)", "REVERB_APP_KEY=$(Nueva-Clave 16)",
        "REVERB_APP_SECRET=$(Nueva-Clave 16)", 'REVERB_HOST=127.0.0.1', "REVERB_PORT=$PuertoReverb",
        'REVERB_SCHEME=http')
}

$instalado = Join-Path $Datos 'instalado'
if (-not (Test-Path $instalado)) {
    # Sin la marca no hay datos de la tienda: se descarta lo que dejó un intento interrumpido.
    if (Test-Path $DatosBase) { Remove-Item -Recurse -Force $DatosBase }
    Write-Host 'Creando la base de datos...'
    & (Join-Path $MariaBin 'mariadb-install-db.exe') "--datadir=$DatosBase" "--password=$($a['CLAVE_ROOT'])"
    if ($LASTEXITCODE -ne 0) { throw 'No se pudo crear la base de datos.' }
}
Iniciar-Base | Out-Null
try {
    $usuarios = "'nexopos'@'localhost', 'nexopos'@'127.0.0.1'"
    Cliente-Base 'mariadb.exe' -e "CREATE DATABASE IF NOT EXISTS nexopos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    foreach ($u in "'nexopos'@'localhost'", "'nexopos'@'127.0.0.1'") {
        Cliente-Base 'mariadb.exe' -e "CREATE USER IF NOT EXISTS $u IDENTIFIED BY '$($a['CLAVE_BASE'])'"
    }
    Cliente-Base 'mariadb.exe' -e "GRANT ALL PRIVILEGES ON nexopos.* TO $usuarios"

    Set-Location $App
    if (-not (Test-Path $instalado)) {
        Write-Host 'Instalando la tienda...'
        Artisan ns:setup '--store_name=Kumbre' '--admin_username=admin' '--admin_email=admin@example.com' "--admin_password=$($a['CLAVE_ADMIN'])" '--language=es'
        Artisan cache:clear
        $tablas = Cliente-Base 'mariadb.exe' -N -e "SHOW TABLES FROM nexopos LIKE 'nexopos_options'"
        if (-not $tablas) { throw 'La instalación de NexoPOS no creó sus tablas.' }
        Set-Content $instalado ''
    }
    Artisan storage:link
    Artisan ns:translate --symlink --force
    Artisan modules:enable KumbrePanel
    Artisan modules:migrate KumbrePanel
    Artisan modules:symlink

    $sembrado = Join-Path $Datos 'sembrado'
    if (-not (Test-Path $sembrado)) {
        Write-Host 'Aplicando nombre, logo e IVA...'
        # Con -Demo se cargan las 30 prendas de ejemplo y el usuario "cajero".
        $opciones = @()
        if ($a['DEMO'] -ne '1') { $opciones = @('--sin-catalogo') }
        $env:NEXOPOS_ROOT = $App
        $env:BRANDING_DIR = Join-Path $Raiz 'branding'
        $env:NX_DEMO_PASSWORD = $a['CLAVE_ADMIN']
        & $Php (Join-Path $Raiz 'herramientas\seed-nexopos.php') @opciones
        if ($LASTEXITCODE -ne 0) { throw 'Falló la configuración de la tienda.' }
        & $Php (Join-Path $Raiz 'herramientas\paneles-nexopos.php')
        if ($LASTEXITCODE -ne 0) { throw 'Falló la configuración del panel.' }
        Set-Content $sembrado ''
    }
} finally {
    Set-Location $Raiz
    Detener-Base
}

Write-Host 'Iniciando...'
Arrancar-Servicios
Esperar-Puerto ([int]$a['PUERTO'])

# Accesos directos y respaldo diario. Si Windows no los permite, la tienda igual funciona.
try {
    $shell = New-Object -ComObject WScript.Shell
    function Crear-Acceso($carpeta, $nombre, $script) {
        $acceso = $shell.CreateShortcut((Join-Path $carpeta "$nombre.lnk"))
        $acceso.TargetPath = "$env:SystemRoot\System32\WindowsPowerShell\v1.0\powershell.exe"
        $acceso.Arguments = "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File `"$(Join-Path $Raiz $script)`""
        $acceso.WindowStyle = 7
        $acceso.IconLocation = Join-Path $Raiz 'branding\kumbre.ico'
        $acceso.Save()
    }
    Crear-Acceso ([Environment]::GetFolderPath('Desktop')) 'Kumbre' 'abrir.ps1'
    Crear-Acceso ([Environment]::GetFolderPath('Startup')) 'Kumbre al encender' 'servicios.ps1'
} catch { Write-Warning "No se crearon los accesos directos: $($_.Exception.Message)" }

try {
    $accion = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File `"$(Join-Path $Raiz 'respaldo.ps1')`""
    $hora = New-ScheduledTaskTrigger -Daily -At '13:00'
    $opciones = New-ScheduledTaskSettingsSet -StartWhenAvailable
    Register-ScheduledTask -TaskName 'Respaldo Kumbre' -Action $accion -Trigger $hora -Settings $opciones -Force | Out-Null
} catch { Write-Warning "No se programó el respaldo diario: $($_.Exception.Message)" }

Write-Host ''
Write-Host "Listo: $direccion"
Write-Host 'Usuario: admin'
Write-Host "Clave:   $($a['CLAVE_ADMIN'])   (anótela; también queda en datos\ajustes.txt)"
