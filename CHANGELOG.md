# Historial de cambios

## 1.1.1

- Corrige el enlace «Configuración» para que apunte al campo de título en Ajustes → Lectura.

## 1.1

- Añade una fecha y hora de fin opcionales en Ajustes → Lectura, según la zona horaria de WordPress. Al vencer, el sitio vuelve a mostrarse automáticamente.
- Ajusta el encabezado `Retry-After` al tiempo restante, con un máximo de una hora.
- Ejecuta `wp_head()` y `wp_footer()` en la página de mantenimiento para que WordPress y los plugins puedan cargar sus recursos.
- Actualiza la descripción del plugin y cambia el enlace «Settings» por «Configuración».

## 1.0

- Primera versión con página de mantenimiento, logotipo del sitio y opciones para personalizar título, mensaje y color de fondo.
