> **Actualizacion de la tienda existente en cPanel:** usa [ACTUALIZAR-BDECOSTORE.md](ACTUALIZAR-BDECOSTORE.md), con las rutas reales y CRON sin terminal. No uses el SQL ni los ZIP de instalacion inicial para actualizar.

# Edición de títulos y textos

Entra a `/admin` y abre **Textos de secciones**. Selecciona **Editar textos** en el componente, modifica los campos y guarda. Recarga la web para ver el resultado. También hay un acceso en el inicio del panel.

Se incluyen portada, historia, calidad, destacados, galería, testimonios, Instagram, tiendas, contacto, pie de página, catálogo, carrito y navegación. Los títulos con distintas tipografías se editan por fragmentos para conservar el diseño. Se admiten saltos de línea y texto plano, sin HTML; cada campo es obligatorio y permite hasta 5000 caracteres.

Los nombres y descripciones de productos se siguen editando en **Productos**, las direcciones y nombres de tiendas en **Puntos de venta**, y los textos alternativos de imágenes en sus módulos actuales. El banner de campaña sigue siendo una imagen: las letras incluidas en esa imagen se cambian reemplazándola. Los campos de texto no cambian las URL de navegación ni de redes sociales. El correo visible sí actualiza su enlace de email en el mismo componente.

## Actualización de una instalación existente

1. Respalda la base de datos y los archivos del hosting.
2. Sube los cambios de `backend/app`, `backend/resources/content` y la migración `backend/database/migrations/2026_11_24_000001_create_section_contents_table.php` a sus directorios equivalentes en Laravel.
3. Desde la carpeta privada de Laravel ejecuta `php artisan migrate --force` y `php artisan optimize:clear`.
4. Compila React desde la raíz del proyecto con `npm run build` y sube el contenido de `dist` a la carpeta pública, conservando el `index.php`, `.htaccess` y almacenamiento del hosting.
5. Abre `/admin/textos`, guarda un cambio y comprueba la página pública tras recargar.

La migración crea únicamente `section_contents` con los textos iniciales; no reemplaza productos, imágenes ni tiendas. No importes el SQL de instalación inicial sobre una base existente. Las siguientes ejecuciones de `migrate` conservan las ediciones guardadas.

El catálogo inicial de campos está en `backend/resources/content/texts.json` y también proporciona los valores de respaldo de React. Conserva las claves al cambiar etiquetas o reorganizar componentes, porque identifican los textos guardados.

## Página de ayuda

La ruta `/ayuda` contiene 10 preguntas desplegables sobre productos, cuidados, pedidos, envíos, cambios, problemas con la web y comentarios. Se accede desde el pie de página y ofrece contacto por WhatsApp al número actual de la tienda.

En **Textos de secciones → Ayuda y consultas** se editan los títulos, preguntas, respuestas, botones y mensaje inicial de WhatsApp. Los nuevos enlaces del pie se editan en **Pie de página**. Los textos iniciales de envíos y cambios invitan a consultar condiciones por WhatsApp; el administrador puede sustituirlos por la información confirmada del negocio.

Para actualizar una instalación existente, sube también `backend/routes/web.php`, el catálogo `backend/resources/content/texts.json` y la migración `2026_12_03_000002_add_help_page_content.php`. Ejecuta `php artisan migrate --force` y `php artisan optimize:clear`, y publica el nuevo contenido de `dist`. La migración conserva las ediciones anteriores del pie y de ayuda; no borra contenido editorial al revertirse.
