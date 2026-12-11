> **Actualizacion de la tienda existente en cPanel:** usa [ACTUALIZAR-BDECOSTORE.md](ACTUALIZAR-BDECOSTORE.md), con las rutas reales y CRON sin terminal. No uses el SQL ni los ZIP de instalacion inicial para actualizar.

# Edición de títulos y textos

## Dirección compartida

En **Textos de secciones → Contacto → Editar textos**, configura **Dirección (también se muestra en el pie de página)** y **Enlace de la dirección**. Ambos lugares muestran la misma dirección y abren el mismo enlace en una pestaña nueva. Se admiten enlaces completos HTTP/HTTPS, incluidos Google Maps. El enlace es opcional; sin él se muestra texto. Vaciar la dirección oculta el bloque en ambos lugares. La dirección anterior del pie se conserva como valor inicial mediante la migración `2026_12_09_000003_add_contact_address.php`, incluida en los ZIP del 10 de diciembre de 2026.

Entra a `/admin` y abre **Textos de secciones**. Selecciona **Editar textos** en el componente, modifica los campos y guarda. Recarga la web para ver el resultado. También hay un acceso en el inicio del panel.

Se incluyen portada, historia, calidad, destacados, galería, testimonios, Instagram, tiendas, contacto, pie de página, catálogo, carrito y navegación. Los títulos con distintas tipografías se editan por fragmentos para conservar el diseño. Se admiten saltos de línea y texto plano, sin HTML, hasta 5000 caracteres por campo.

Desde la versión del 9 de diciembre de 2026, los títulos y textos superiores pueden dejarse vacíos para ocultarlos. El editor visual TipTap permite dar formato a palabras seleccionadas con negrita, cursiva, subrayado, tachado y color, y ofrece tamaños de bloque en la barra. Los botones y enlaces mantienen sus etiquetas obligatorias. TipTap utiliza la columna `styles` de esa versión; no agrega migraciones. Los ZIP finales están en `deployment/updates/20261210/`.

Los nombres y descripciones de productos se siguen editando en **Productos**, las direcciones y nombres de tiendas en **Puntos de venta**, y los textos alternativos de imágenes en sus módulos actuales. El banner de campaña sigue siendo una imagen: las letras incluidas en esa imagen se cambian reemplazándola. Los campos de texto no cambian las URL de navegación ni de redes sociales. El correo visible sí actualiza su enlace de email en el mismo componente.

## Actualización de una instalación existente

Sigue [la guía de actualización por CRON](ACTUALIZAR-BDECOSTORE.md). Incluye respaldo, ZIP de backend, comprobación y migraciones por CRON, y ZIP de frontend. Conserva el `.env`, la APP_KEY y los archivos subidos. No importes el SQL de instalación inicial ni ejecutes seeders.

El catálogo inicial de campos está en `backend/resources/content/texts.json` y también proporciona los valores de respaldo de React. Conserva las claves al cambiar etiquetas o reorganizar componentes, porque identifican los textos guardados.

## Envíos y devoluciones

La ruta `/envios-y-devoluciones` reemplaza la página anterior de preguntas frecuentes. `/ayuda` redirige a la nueva ruta. Se accede desde el menú y el pie de página.

En **Textos de secciones → Envíos y devoluciones** se editan título, plazo de envío, tarifas, recomendaciones, correo de administración, condiciones de devolución, plazos de reembolso y cambios. Los títulos conservan el editor visual; los párrafos y viñetas son editables y se pueden ocultar vaciándolos. El correo debe ser válido y su enlace se actualiza automáticamente.

Los valores iniciales confirmados por el usuario son: entrega de 1 a 3 días laborables, S/12 para pedidos inferiores a S/59.99 y gratis para pedidos superiores a S/60.00. Se conservaron literalmente los límites solicitados, sin introducir una regla para S/59.99 o S/60.00. Esta página informa de las condiciones: no agrega cálculos de envío al carrito.

Devoluciones: productos sin usar y con empaque original, dentro de 28 días desde la entrega; reembolso completo si cumplen las condiciones, dentro de 7 días desde su aprobación. No se ofrecen cambios; para otra talla o color se realiza otro pedido. Estas condiciones fueron confirmadas por el usuario tomando como referencia la imagen proporcionada.

La migración `2026_12_09_000004_add_shipping_returns_page.php` añade los campos nuevos y cambia el enlace estándar del menú/pie. Conserva las antiguas respuestas como datos archivados y no sobrescribe ediciones posteriores de los campos nuevos. Está incluida en la entrega del 10 de diciembre de 2026 junto con las rutas y el frontend compilado.
