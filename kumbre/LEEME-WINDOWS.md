# Tienda en un computador con Windows

NexoPOS funciona dentro del computador, sin Docker, sin mensualidad y sin necesidad de internet para vender.
Se abre desde el acceso directo **Kumbre** del escritorio.

## Requisitos
- Windows 10 u 11 de 64 bits, actualizado (Windows 10 versión 1903 o posterior).
- 4 GB de memoria y unos 2 GB libres (estimación).

El paquete trae PHP, MariaDB, el servidor web y el componente Visual C++ de Microsoft. No descarga nada al instalar.

## Instalación
1. Descomprimir `Kumbre-Windows.zip` en `C:\`, de modo que quede `C:\Kumbre`. No mover la carpeta después.
2. Doble clic en **Instalar.cmd**. Si Windows muestra un aviso de seguridad: *Más información* → *Ejecutar de todas formas*.
   - Para probar con 30 prendas de ejemplo: **Instalar-de-prueba.cmd**.
   - Si el puerto 8000 está ocupado, en una ventana de comandos: `Instalar.cmd -Puerto 8010`.
3. Anotar la clave que muestra al final (usuario `admin`).

La tienda se inicia sola al entrar a Windows.

## Respaldos
- Se hacen solos todos los días a las 13:00 (o al encender el equipo) en `Documentos\Respaldos Kumbre`. Se guardan los últimos 14.
- **Están en el mismo disco.** Conviene copiar esa carpeta a un pendrive o a una nube. El archivo contiene datos de la tienda y claves: no compartirlo.
- A mano: `powershell -ExecutionPolicy Bypass -File .\respaldo.ps1`
- Recuperar: `powershell -ExecutionPolicy Bypass -File .\restaurar.ps1 "C:\ruta\al\respaldo.zip"`

## Problemas
| Síntoma | Qué hacer |
|---|---|
| La página no abre | Abrir el acceso directo **Kumbre** y esperar un minuto |
| Sigue sin abrir | Reiniciar el equipo. Si persiste, revisar la carpeta `datos\registros` |
| Cerrar la tienda por completo | `powershell -ExecutionPolicy Bypass -File .\detener.ps1` |

## Borrar la prueba antes de usar de verdad
Ejecutar `detener.ps1`, borrar la carpeta `C:\Kumbre` y descomprimir el ZIP de nuevo. Luego, **Instalar.cmd**.

## Armar el paquete (en Linux)
`kumbre/armar-paquete.sh` genera `Kumbre-Windows.zip` a partir de esta rama.
