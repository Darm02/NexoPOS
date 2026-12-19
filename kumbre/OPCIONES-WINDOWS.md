# Opciones gratuitas para probar en Windows

Revisado el 18/12/2026 en las páginas de descarga. **Ninguna se ha probado todavía en Windows.**

| Opción | Tipo | Versión gratis vigente | Licencia |
|---|---|---|---|
| uniCenta oPOS | Programa de escritorio (Java) | 5.0 | Código abierto (GPL) |
| Aronium | Programa de escritorio | Actualizado en junio de 2026 | Gratis, **no** es código abierto |
| Dolibarr (DoliWamp) | Web instalada en el PC | 24.0.4 (25/11/2026) | Código abierto (GPL) |
| NexoPOS (esta rama) | Web instalada en el PC | 6.3.0 con parches | Código abierto (GPL-3.0) |

## 1. uniCenta oPOS
- Descarga: [instalador 5.0 en SourceForge](https://sourceforge.net/projects/unicentaopos/files/releases/windows/) (`unicenta-opos-5.0-1.msi`).
- **Ojo:** la versión nueva (5.5.2, en unicenta.com) es solo para clientes y suscriptores. Los archivos libres de la 5.0 son de diciembre de 2023.
- Según las notas de la 5.0, no requiere instalar Java ni un servidor de base de datos.
- Trae español y lector de códigos. Falta confirmar fotos y tallas/colores.

## 2. Aronium
- Descarga: <https://aronium.com/en/download>
- El proyecto declara que la versión gratuita se puede usar sin plazo; hay versiones y extensiones pagadas.
- No publica en lo revisado los límites de la versión gratis ni si trae español: confirmarlo al instalar.

## 3. Dolibarr (DoliWamp)
- Descarga: [instalador para Windows](https://sourceforge.net/projects/dolibarr/files/Dolibarr%20installer%20for%20Windows%20(DoliWamp)/)
- Trae todo incluido (servidor y base de datos). Después de instalar, activar los módulos **Productos**, **Existencias**, **Variantes de productos**, **Códigos de barras** y **TakePOS** (la caja).
- Es el más completo y el que tiene más pantallas.

## 4. NexoPOS
- Instrucciones en [LEEME-WINDOWS.md](LEEME-WINDOWS.md). No requiere Docker: el paquete `Kumbre-Windows.zip` trae todo.
- Para probar: doble clic en `Instalar-de-prueba.cmd` (30 prendas de ejemplo).

## Qué probar en cada una
Anotar Sí, No o una observación.

| Prueba | uniCenta | Aronium | Dolibarr | NexoPOS |
|---|---|---|---|---|
| Crear una prenda con talla, color y foto | | | | |
| Ponerle código e imprimir la etiqueta | | | | |
| Vender escaneando el código | | | | |
| El stock queda en 0 después de vender | | | | |
| Ver las ventas del día | | | | |
| Hacer un respaldo y recuperarlo | | | | |
| Está completo en español | | | | |
| Vende sin internet | | | | |
| Qué tan fácil se siente (1 a 5) | | | | |

## Anexo: pago único (no son gratis)
| Programa | Precio publicado | Nota |
|---|---|---|
| [MIVO](https://mivo.lat/punto-de-venta-sin-mensualidad/) | US$29,99 una vez | 15 días de prueba; nube opcional US$7,99 al mes |
| [Kardex](https://kardex.lat/) | US$49,99 una vez (1 computador) | No indica prueba gratis |
| [eleventa](https://eleventa.com/) | La web oficial no lo muestra; un [revendedor](https://www.comparasoftware.cl/eleventa-punto-de-venta) publica cerca de US$81 | 30 días de prueba |

Ninguna de las páginas leídas de MIVO, Kardex y eleventa ofrece boleta del SII.
