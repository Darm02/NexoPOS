#!/bin/sh
set -eu
cd /var/www/html

ENV_FILE=storage/app/nexopos.env
as_web() { su -s /bin/sh www-data -c "$*"; }

# Tras reiniciar el equipo, Docker no respeta depends_on: se espera a la base (máx. 120 s).
intentos=0
until php -r 'exit(@fsockopen("db", 3306) ? 0 : 1);'; do
    intentos=$((intentos + 1))
    [ "$intentos" -ge 120 ] && { echo "La base de datos no respondió." >&2; exit 1; }
    sleep 1
done

if [ "${1:-web}" = "web" ]; then
    PUERTO="${KUMBRE_PUERTO:-8000}"
    # El .env vive en el volumen: conserva la APP_KEY entre reinicios y reconstrucciones.
    if [ ! -s "$ENV_FILE" ]; then
        APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
        ( umask 077; cat > "$ENV_FILE" <<ENV
APP_NAME="NexoPOS"
APP_ENV=production
APP_KEY=$APP_KEY
APP_DEBUG=false
LOG_CHANNEL=stack
LOG_LEVEL=warning
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=nexopos
DB_USERNAME=nexopos
CACHE_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=database
SESSION_DRIVER=file
SESSION_LIFETIME=480
SESSION_COOKIE=kumbre_session
MAIL_MAILER=log
NS_ENV=production
TELESCOPE_ENABLED=false
ENV
        )
    fi

    set_env() {
        if grep -q "^$1=" "$ENV_FILE"; then sed -i "s|^$1=.*|$1=$2|" "$ENV_FILE"; else echo "$1=$2" >> "$ENV_FILE"; fi
    }
    add_env() { grep -q "^$1=" "$ENV_FILE" || set_env "$1" "$2"; }
    random() { php -r 'echo bin2hex(random_bytes(16));'; }
    # Se escriben en cada arranque: tras restaurar un respaldo en otro equipo, la clave
    # de la base y el puerto son los de este.
    set_env DB_PASSWORD "$NX_DB_PASSWORD"
    set_env APP_URL "http://localhost:$PUERTO"
    set_env SANCTUM_STATEFUL_DOMAINS "localhost:$PUERTO,127.0.0.1:$PUERTO"
    add_env REVERB_APP_ID "$(random)"
    add_env REVERB_APP_KEY "$(random)"
    add_env REVERB_APP_SECRET "$(random)"
    set_env REVERB_HOST reverb
    set_env REVERB_PORT 8080
    set_env REVERB_SCHEME http
    set_env BROADCAST_DRIVER reverb
    chown www-data:www-data "$ENV_FILE"

    if [ ! -f storage/app/.installed ]; then
        as_web "php artisan ns:setup --store_name='Kumbre' --admin_username=admin --admin_email=admin@example.com --admin_password=\"\$NX_ADMIN_PASSWORD\" --language=es"
        as_web "php artisan cache:clear"
        as_web "php -r 'require \"vendor/autoload.php\"; \$a = require \"bootstrap/app.php\"; \$a->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); exit(Illuminate\\Support\\Facades\\Schema::hasTable(\"nexopos_options\") ? 0 : 1);'"
        touch storage/app/.installed
    fi

    as_web "php artisan storage:link --force"
    as_web "php artisan ns:translate --symlink --force"
    as_web "php artisan modules:enable KumbrePanel"
    as_web "php artisan modules:migrate KumbrePanel"
    as_web "php artisan modules:symlink"
    # El comando anterior recrea la carpeta con 0700 y NexoPOS lo avisa como error.
    chmod 755 public/modules

    if [ ! -f storage/app/.seeded ]; then
        # Con KUMBRE_DEMO=1 se cargan las 30 prendas de ejemplo y el usuario "cajero".
        opciones="--sin-catalogo"
        [ "${KUMBRE_DEMO:-0}" = "1" ] && opciones=""
        export BRANDING_DIR=/opt/kumbre/branding
        export NX_DEMO_PASSWORD="$NX_ADMIN_PASSWORD"
        if as_web "php /opt/kumbre/scripts/seed-nexopos.php $opciones" \
            && as_web "php /opt/kumbre/scripts/paneles-nexopos.php"; then
            touch storage/app/.seeded
        else
            echo "AVISO: la configuración inicial falló; se reintentará en el próximo arranque." >&2
        fi
    fi

    exec apache2-foreground
fi

# NexoPOS avisa "programación de tareas deshabilitada" sin una cola con proceso propio.
if [ "$1" = "worker" ]; then
    exec su -s /bin/sh www-data -c "exec php artisan queue:listen --tries=3 --timeout=120"
fi

if [ "$1" = "reverb" ]; then
    exec su -s /bin/sh www-data -c "exec php artisan reverb:start --host=0.0.0.0 --port=8080"
fi

exec su -s /bin/sh www-data -c "exec php artisan schedule:work"
