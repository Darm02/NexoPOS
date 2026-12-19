# Tienda en un computador con Windows

NexoPOS funciona dentro del computador, sin mensualidad y sin necesidad de internet para vender.
Se abre desde el acceso directo **Kumbre** del escritorio.

## Requisitos
- Windows 10 u 11 de 64 bits, con la virtualización activada en la BIOS.
- 8 GB de memoria y unos 10 GB libres (estimación).
- [Docker Desktop](https://www.docker.com/products/docker-desktop/), con WSL 2. Es gratis para empresas pequeñas (menos de 250 personas y menos de US$10 millones al año).
- Internet solo para instalar y actualizar.

## Instalación
1. Instalar Docker Desktop, abrirlo y esperar a que diga *Engine running*. En sus ajustes, activar **Start Docker Desktop when you sign in**.
2. Descargar [esta rama en ZIP](https://github.com/Darm02/NexoPOS/archive/refs/heads/kumbre.zip) y descomprimirla en `C:\Kumbre`. No mover la carpeta después: el respaldo diario apunta a ella.
3. Abrir PowerShell en la carpeta `kumbre` y ejecutar:
   ```powershell
   powershell -ExecutionPolicy Bypass -File .\instalar.ps1
   ```
   Para probar con 30 prendas de ejemplo: agregar `-Demo`. Si el puerto 8000 está ocupado: `-Puerto 8010`.
4. Anotar la clave que muestra al final (usuario `admin`).

## Respaldos
- Se hacen solos todos los días a las 13:00 (o al encender el equipo) en `Documentos\Respaldos Kumbre`, **si Docker Desktop está abierto**. Se guardan los últimos 14.
- **Están en el mismo disco.** Conviene copiar esa carpeta a un pendrive o a una nube. El archivo contiene datos de la tienda y claves: no compartirlo.
- A mano: `.\respaldo.ps1`
- Recuperar: `.\restaurar.ps1 "C:\ruta\al\respaldo.zip"`

## Problemas
| Síntoma | Qué hacer |
|---|---|
| La página no abre | Abrir Docker Desktop y esperar un par de minutos |
| Sigue sin abrir | En la carpeta `kumbre`: `docker compose up -d` y luego `docker compose logs app` |
| Desinstalar conservando los datos | `docker compose down` |

`docker compose down -v` **borra las ventas y las prendas**.

## Borrar la prueba antes de usar de verdad
Si se instaló con `-Demo`, ejecutar `docker compose down -v`, borrar el archivo `.env` y volver a instalar sin `-Demo`.
