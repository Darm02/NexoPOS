# Rutas y funciones que usan los demás scripts. No se ejecuta directamente.
$ErrorActionPreference = 'Stop'
$Raiz = $PSScriptRoot
$App = Join-Path $Raiz 'app'
$Datos = Join-Path $Raiz 'datos'
$Config = Join-Path $Raiz 'config'
$Registros = Join-Path $Datos 'registros'
$Php = Join-Path $Raiz 'runtime\php\php.exe'
$PhpCgi = Join-Path $Raiz 'runtime\php\php-cgi.exe'
$MariaBin = Join-Path $Raiz 'runtime\mariadb\bin'
$Caddy = Join-Path $Raiz 'runtime\caddy\caddy.exe'
$DatosBase = Join-Path $Datos 'mariadb'
$PuertoBase = 3307
$PuertoReverb = 8081
$PuertosPhp = 9100..9105
$env:PHPRC = $Config

function Escribir-Lineas($ruta, $lineas) { [IO.File]::WriteAllLines($ruta, [string[]]$lineas) }

function Leer-Ajustes {
    $ajustes = @{}
    Get-Content (Join-Path $Datos 'ajustes.txt') | ForEach-Object { $k, $v = $_ -split '=', 2; if ($k) { $ajustes[$k] = $v } }
    $ajustes
}

function Puerto-Abierto([int]$puerto) {
    $cliente = New-Object Net.Sockets.TcpClient
    try { $cliente.Connect('127.0.0.1', $puerto); $true } catch { $false } finally { $cliente.Close() }
}

function Esperar-Puerto([int]$puerto, [int]$segundos = 90) {
    $limite = (Get-Date).AddSeconds($segundos)
    while (-not (Puerto-Abierto $puerto)) {
        if ((Get-Date) -gt $limite) { throw "El puerto $puerto no respondió. Revise la carpeta datos\registros." }
        Start-Sleep -Milliseconds 500
    }
}

# Los procesos comparten la consola de quien los inicia y escriben en datos\registros.
function Iniciar-Proceso($nombre, $programa, $argumentos) {
    Start-Process -FilePath $programa -ArgumentList $argumentos -WorkingDirectory $App -NoNewWindow -PassThru `
        -RedirectStandardOutput (Join-Path $Registros "$nombre.log") `
        -RedirectStandardError (Join-Path $Registros "$nombre.error.log")
}

function Iniciar-Base {
    $proceso = Iniciar-Proceso 'base' (Join-Path $MariaBin 'mariadbd.exe') @(
        "--defaults-file=`"$(Join-Path $DatosBase 'my.ini')`"", "--port=$PuertoBase", '--bind-address=127.0.0.1',
        '--character-set-server=utf8mb4', '--collation-server=utf8mb4_unicode_ci', '--console')
    Esperar-Puerto $PuertoBase
    $proceso
}

function Cliente-Base($programa) {
    $env:MYSQL_PWD = (Leer-Ajustes)['CLAVE_ROOT']
    & (Join-Path $MariaBin $programa) --user=root --host=127.0.0.1 "--port=$PuertoBase" --skip-ssl @args
    if ($LASTEXITCODE -ne 0) { throw "Falló la base de datos ($programa)." }
}

function Detener-Base { Cliente-Base 'mariadb-admin.exe' shutdown }

# PHP y el servidor web se configuran en cada arranque, con las rutas de esta carpeta.
function Generar-Configuracion {
    New-Item -ItemType Directory -Force $Config, $Registros, (Join-Path $Datos 'tmp') | Out-Null
    $r = $Raiz.Replace('\', '/')
    $ini = @(
        "extension_dir=`"$r/runtime/php/ext`"",
        'extension=curl', 'extension=fileinfo', 'extension=gd', 'extension=intl', 'extension=mbstring',
        'extension=exif', 'extension=openssl', 'extension=pdo_mysql', 'extension=sodium', 'extension=zip',
        'zend_extension=opcache', 'opcache.enable=1', 'opcache.memory_consumption=128',
        'opcache.max_accelerated_files=20000', 'opcache.revalidate_freq=60',
        'realpath_cache_size=4096K', 'realpath_cache_ttl=600',
        "curl.cainfo=`"$r/runtime/php/cacert.pem`"", "openssl.cafile=`"$r/runtime/php/cacert.pem`"",
        'memory_limit=384M', 'upload_max_filesize=20M', 'post_max_size=24M', 'max_execution_time=120',
        'date.timezone=America/Santiago', 'expose_php=Off', 'display_errors=Off', 'log_errors=On',
        "error_log=`"$r/datos/registros/php.log`"", "sys_temp_dir=`"$r/datos/tmp`"", "upload_tmp_dir=`"$r/datos/tmp`""
    )
    Escribir-Lineas (Join-Path $Config 'php.ini') $ini

    $puerto = (Leer-Ajustes)['PUERTO']
    $php_fastcgi = ($PuertosPhp | ForEach-Object { "127.0.0.1:$_" }) -join ' '
    Escribir-Lineas (Join-Path $Config 'Caddyfile') @(
        '{', '    admin off', '    auto_https off', '    persist_config off', '}',
        "http://localhost:$puerto, http://127.0.0.1:$puerto {",
        '    bind 127.0.0.1',
        '    handle /app/* {', "        reverse_proxy 127.0.0.1:$PuertoReverb", '    }',
        '    handle {',
        "        root * `"$r/app/public`"",
        "        php_fastcgi $php_fastcgi {", '            lb_policy least_conn', '        }',
        '        file_server', '    }',
        '}'
    )
}

function Arrancar-Servicios {
    Start-Process powershell.exe -WindowStyle Hidden -ArgumentList @(
        '-NoProfile', '-ExecutionPolicy', 'Bypass', '-WindowStyle', 'Hidden', '-File', "`"$(Join-Path $Raiz 'servicios.ps1')`"")
}

function Procesos-Propios {
    $carpeta = (Join-Path $Raiz 'runtime') + '\'
    Get-Process -ErrorAction SilentlyContinue | Where-Object { $_.Path -and $_.Path.StartsWith($carpeta, 'OrdinalIgnoreCase') }
}

# Pide al supervisor que cierre todo y espera a que termine; si no responde, mata sus procesos.
function Detener-Servicios {
    New-Item -ItemType Directory -Force $Datos | Out-Null
    $marca = Join-Path $Datos 'detener'
    Set-Content $marca ''
    $unico = New-Object Threading.Mutex($false, 'Local\KumbreServicios')
    try { $libre = $unico.WaitOne(40000) } catch [Threading.AbandonedMutexException] { $libre = $true }
    if ($libre) { $unico.ReleaseMutex() }
    Procesos-Propios | Stop-Process -Force    # la marca queda: la borra el próximo arranque
}
