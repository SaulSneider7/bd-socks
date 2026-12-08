> **Actualizacion de la tienda existente en cPanel:** usa [ACTUALIZAR-BDECOSTORE.md](ACTUALIZAR-BDECOSTORE.md), con las rutas reales y CRON sin terminal. No uses el SQL ni los ZIP de instalacion inicial para actualizar.

# Banner de campaña

En el panel, abre **Banner de campaña** y pulsa **Guardar banner** después de modificarlo.

- Imagen principal: JPG, PNG o WebP de hasta 5 MB. Recomendado: 1920 × 480 px.
- **Enlace al hacer clic**: dirección completa HTTP/HTTPS, opcional. Se abre en la misma pestaña. Vacía el campo para quitar el enlace.
- En móviles, el banner principal tiene una altura mínima de 200 px y se amplía con recorte centrado. Mantén el contenido importante en el centro.
- **Imagen para móviles**: opcional, recomendado 800 × 600 px, hasta 5 MB. En pantallas menores a 768 px sustituye a la principal y se muestra completa, sin recortar. Puedes quitarla con la casilla del panel.
- En escritorio se conserva la proporción original de la imagen principal.
- La descripción sirve como texto alternativo y nombre accesible del enlace.
- Desactiva **Mostrar banner en la página** para ocultarlo. Sin imagen o desactivado, no ocupa espacio.

## Actualizar el hosting

La actualización de enlace e imagen móvil requiere la nueva migración. El ZIP antiguo `banner-campana.zip` no incluye estas mejoras.

1. Respalda los archivos y la base de datos.
2. Sube los archivos modificados de `backend/app` y `backend/resources/views/filament/pages/campaign-banner.blade.php` a la carpeta privada de Laravel.
3. Sube `backend/database/migrations/2026_12_03_000001_add_banner_options_to_media_images.php` y ejecuta `php artisan migrate --force` desde la carpeta de Laravel. Después ejecuta `php artisan optimize:clear`.
4. Compila desde la raíz con `npm run build` y sube el contenido de `dist` a la carpeta pública, conservando `index.php`, `.htaccess` y las imágenes subidas.
5. Abre `/admin/campaign-banner`, configura el enlace y comprueba el inicio en escritorio y móvil.

La migración añade campos opcionales a `media_images`; conserva los banners y las imágenes existentes. No importes el SQL de instalación inicial sobre la base de producción.
