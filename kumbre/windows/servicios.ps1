# Mantiene la tienda funcionando: inicia la base de datos, PHP y el servidor web, y reinicia
# lo que se caiga. Se inicia solo al encender el equipo; no muestra ninguna ventana.
. (Join-Path $PSScriptRoot 'comun.ps1')

$unico = New-Object Threading.Mutex($false, 'Local\KumbreServicios')
if (-not $unico.WaitOne(0)) { exit }

$marca = Join-Path $Datos 'detener'
Remove-Item $marca -ErrorAction SilentlyContinue
Procesos-Propios | Stop-Process -Force    # restos de una sesión que se cerró mal
Generar-Configuracion
$env:PHP_FCGI_MAX_REQUESTS = '0'

$servicios = [ordered]@{}
# Cada proceso con su propia caché: si la comparten, en Windows se pueden trabar al arrancar.
foreach ($p in $PuertosPhp) { $servicios["php-$p"] = @($PhpCgi, @('-d', "opcache.cache_id=kumbre-$p", '-b', "127.0.0.1:$p")) }
$servicios['tiempo-real'] = @($Php, @('artisan', 'reverb:start', '--host=127.0.0.1', "--port=$PuertoReverb"))
$servicios['cola'] = @($Php, @('artisan', 'queue:work', '--tries=3', '--timeout=120'))
$servicios['tareas'] = @($Php, @('artisan', 'schedule:work'))
$servicios['web'] = @($Caddy, @('run', '--config', "`"$(Join-Path $Config 'Caddyfile')`"", '--adapter', 'caddyfile'))

$activos = @{}
try {
    Iniciar-Base | Out-Null
    while (-not (Test-Path $marca)) {
        if (-not (Puerto-Abierto $PuertoBase)) { Iniciar-Base | Out-Null }
        foreach ($nombre in $servicios.Keys) {
            if (-not $activos[$nombre] -or $activos[$nombre].HasExited) {
                $activos[$nombre] = Iniciar-Proceso $nombre $servicios[$nombre][0] $servicios[$nombre][1]
            }
        }
        Start-Sleep 2
    }
} finally {
    $activos.Values | Where-Object { -not $_.HasExited } | Stop-Process -Force
    if (Puerto-Abierto $PuertoBase) { Detener-Base }
    $unico.ReleaseMutex()
}
