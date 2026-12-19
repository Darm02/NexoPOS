#!/bin/bash
# Arma Kumbre-Windows.zip (instalador sin Docker). Se ejecuta en Linux; necesita Docker, jq, unzip y zip.
#   ./armar-paquete.sh [ruta-del-zip]
set -euo pipefail
repo=$(cd "$(dirname "$0")/.." && pwd)
salida=$(realpath -m "${1:-$repo/../Kumbre-Windows.zip}")
cache=${KUMBRE_CACHE:-$HOME/.cache/kumbre-paquete}
mkdir -p "$cache"
obra=$(mktemp -d)
trap 'rm -rf "$obra"' EXIT
k=$obra/Kumbre

bajar() { [ -s "$cache/$1" ] || { curl -fsSL -o "$cache/$1.parte" "$2" && mv "$cache/$1.parte" "$cache/$1"; }; }
comprobar() { echo "$2  $cache/$1" | "$3" -c --quiet; }

curl -fsSL https://downloads.php.net/~windows/releases/releases.json -o "$obra/php.json"
curl -fsSL https://downloads.mariadb.org/rest-api/mariadb/11.4/latest/ -o "$obra/maria.json"
php_zip=$(jq -r '."8.3"."nts-vs16-x64".zip.path' "$obra/php.json")
maria_zip=$(jq -r '.releases[].files[].file_name | select(test("winx64.zip$"))' "$obra/maria.json")
caddy=$(curl -fsSL https://api.github.com/repos/caddyserver/caddy/releases/latest | jq -r .tag_name)
caddy_zip=caddy_${caddy#v}_windows_amd64.zip
caddy_url=https://github.com/caddyserver/caddy/releases/download/$caddy

bajar "$php_zip" "https://downloads.php.net/~windows/releases/$php_zip"
bajar "$maria_zip" "$(jq -r '.releases[].files[] | select(.file_name | test("winx64.zip$")) | .file_download_url' "$obra/maria.json")"
bajar "$caddy_zip" "$caddy_url/$caddy_zip"
bajar vc_redist.x64.exe https://aka.ms/vs/17/release/vc_redist.x64.exe
bajar cacert.pem https://curl.se/ca/cacert.pem
comprobar cacert.pem "$(curl -fsSL https://curl.se/ca/cacert.pem.sha256 | cut -d' ' -f1)" sha256sum
comprobar "$php_zip" "$(jq -r '."8.3"."nts-vs16-x64".zip.sha256' "$obra/php.json")" sha256sum
comprobar "$maria_zip" "$(jq -r '.releases[].files[] | select(.file_name | test("winx64.zip$")) | .checksum.sha256sum' "$obra/maria.json")" sha256sum
comprobar "$caddy_zip" "$(curl -fsSL "$caddy_url/caddy_${caddy#v}_checksums.txt" | grep " $caddy_zip\$" | cut -d' ' -f1)" sha512sum

docker build -q -f "$repo/kumbre/paquete.Dockerfile" --output "type=local,dest=$k/app" "$repo"
rm -f "$k/app/.env"

mkdir -p "$k/runtime/php" "$k/runtime/caddy" "$k/herramientas"
unzip -q "$cache/$php_zip" -d "$k/runtime/php"
unzip -q "$cache/$caddy_zip" -d "$k/runtime/caddy"
unzip -q "$cache/$maria_zip" -d "$obra/maria"
mv "$obra"/maria/mariadb-* "$k/runtime/mariadb"
# Fuera lo que la tienda no usa: símbolos de depuración, cabeceras y pruebas.
(cd "$k/runtime/mariadb" && rm -rf include mysql-test sql-bench && find . \( -name '*.pdb' -o -name '*.lib' \) -delete)
rm -rf "$k/runtime/php/dev"
cp "$cache/vc_redist.x64.exe" "$k/runtime/"
cp "$cache/cacert.pem" "$k/runtime/php/"
chmod 755 "$k" "$k/app"

cp "$repo"/kumbre/windows/*.ps1 "$repo"/kumbre/windows/*.cmd "$k/"
cp "$repo/kumbre/LEEME-WINDOWS.md" "$k/LEEME.txt"
cp "$repo"/kumbre/scripts/*.php "$k/herramientas/"
cp -r "$repo/kumbre/branding" "$k/branding"

rm -f "$salida"
(cd "$obra" && zip -qr "$salida" Kumbre)
ls -lh "$salida"
