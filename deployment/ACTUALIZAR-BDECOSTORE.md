# Actualizar bdecostore.com sin terminal — 5 de diciembre de 2026

Esta entrega actualiza la tienda existente: textos editables, ayuda `/ayuda`, banner con enlace e imagen móvil y los demás cambios actuales del proyecto. No es una instalación nueva.

## 1. Respaldo y preparación

Descarga un respaldo de la base actual desde phpMyAdmin y de ambas carpetas desde Administrador de archivos. Activa **Mostrar archivos ocultos**. Guarda los respaldos fuera del dominio.

- Frontend: `/home1/emesmaco/bdecostore.com`
- Backend: `/home1/emesmaco/bd-socks-app`

Conserva `.env`, `APP_KEY`, usuarios, base de datos y ambas carpetas `storage`. No importes el SQL de instalación ni uses los ZIP de instalación anteriores. Los ZIP nuevos no incluyen `.env`, datos locales ni imágenes subidas. No elimines las carpetas existentes para extraer los ZIP.

Selecciona PHP **8.4 (como mínimo 8.4.1)** en MultiPHP Manager. CRON también debe usar PHP 8.4; la versión del dominio no garantiza la versión de CRON. Confirma la ruta del ejecutable PHP que indica tu cPanel o tu proveedor. El ejemplo de esta guía usa `/usr/local/bin/ea-php84`, según la documentación de cPanel.

En el `.env` privado conserva tus credenciales reales y comprueba:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://bdecostore.com
FRONTEND_URL=https://bdecostore.com
PUBLIC_UPLOADS_IN_WEBROOT=true
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=sync
```

No generes otra APP_KEY. Conserva `index.php` y `.htaccess` públicos, incluidos los bloques PHP de cPanel. Tu `index.php` debe apuntar a `/home1/emesmaco/bd-socks-app` y usar `$app->usePublicPath(__DIR__)` antes de `handleRequest`, como en la entrega original.

## 2. Subir el backend

Usa los archivos de `deployment/updates/20261205/`. Haz el cambio en horario de poco tráfico: entre la subida del backend y las migraciones puede haber errores temporales de la API.

1. Sube `backend-actualizacion.zip` **dentro de `/home1/emesmaco/bd-socks-app`** y extrae allí, reemplazando los archivos coincidentes. Debe quedar `bd-socks-app/update-cpanel.php`, sin otra carpeta anidada. Incluye `vendor` de producción compatible; no necesitas Composer en el hosting.
2. Conserva los directorios `storage` y `bootstrap/cache` existentes y con permisos de escritura. Permisos habituales: directorios 755, archivos 644.
3. Elimina el ZIP privado al terminar la extracción.

## 3. Comprobar mediante CRON

En cPanel → **Trabajos de cron**, selecciona cada 5 minutos (`*/5 * * * *`). El horario va en los campos de cPanel; pega solo esto en **Comando**:

```sh
/usr/local/bin/ea-php84 /home1/emesmaco/bd-socks-app/update-cpanel.php --check >> /home1/emesmaco/bd-socks-app/storage/logs/update-20261205.log 2>&1
```

Espera la ejecución y abre `bd-socks-app/storage/logs/update-20261205.log` con Administrador de archivos. Debe terminar en **PRECOMPROBACION OK**. Es normal que las migraciones nuevas aparezcan pendientes. No se muestran contraseñas en el resultado normal; el log se guarda fuera del dominio.

Si no aparece el archivo o indica que PHP no existe, confirma el ejecutable con el proveedor. Si falta una extensión, actívala para PHP CLI y web. Se comprueban MySQL, GD, intl, mbstring y las demás extensiones necesarias. Si se detecta una configuración antigua, retira únicamente `bd-socks-app/bootstrap/cache/config.php` y repite la comprobación: es un archivo generado, no tu `.env`.

## 4. Ejecutar la actualización

Cuando la comprobación pase, **edita el mismo CRON** y cambia `--check` por `--run`:

```sh
/usr/local/bin/ea-php84 /home1/emesmaco/bd-socks-app/update-cpanel.php --run >> /home1/emesmaco/bd-socks-app/storage/logs/update-20261205.log 2>&1
```

El script bloquea ejecuciones simultáneas, pone Laravel en mantenimiento, limpia cachés, reconstruye el registro de paquetes y ejecuta únicamente migraciones pendientes con `migrate --force`. No ejecuta `migrate:fresh`, seeders, importaciones ni cambios de contraseña. Al terminar quita el mantenimiento y registra **ACTUALIZACION COMPLETADA**.

Comprueba ese mensaje y el archivo `storage/app/private/update-20261205.done`. Luego **elimina el CRON**. Si vuelve a ejecutarse antes de eliminarlo, el marcador evita repetir la actualización. Este CRON es temporal; estas funcionalidades no necesitan uno permanente.

## 5. Subir el frontend y verificar

Sube `frontend-actualizacion.zip` dentro de **`/home1/emesmaco/bdecostore.com`** y extráelo reemplazando coincidencias. Debe quedar `bdecostore.com/index.html`, sin una carpeta `dist` adicional. Conserva los assets anteriores durante la actualización para pestañas abiertas; el ZIP incorpora los nuevos. Elimina el ZIP público inmediatamente después de extraerlo.

El paquete conserva `index.php`, `.htaccess` y `storage` porque no los incluye.

Comprueba en una ventana privada:

- `/`, `/catalogo` y `/ayuda`, también al recargar directamente.
- `/api/content`: JSON con `texts`, productos e imágenes correctas.
- `/admin`: acceso con tu usuario actual; productos, destacados, imágenes y tiendas existentes.
- `/admin/textos`: editar y guardar un texto, comprobarlo en la web y restaurar el texto si era una prueba.
- `/admin/campaign-banner`: enlace e imagen móvil, visibilidad en escritorio y teléfono.
- Subida de una imagen y su visualización desde `/storage/...`.
- Carrito y enlace de WhatsApp con los productos seleccionados.

Si todo está bien, elimina `update-cpanel.php`. Conserva el log privado, marcadores y respaldos.

## Si falla

Elimina primero el CRON y revisa el log y `storage/logs/laravel.log`. El script conserva el mantenimiento si falla después de activarlo y no repite automáticamente un intento incompleto. No borres tablas ni cambies la clave de la aplicación.

Corrige la causa antes de reintentar. Las migraciones MySQL pueden quedar parcialmente aplicadas si hay un corte: revisa columnas y tabla `migrations` con phpMyAdmin; si hay discrepancias, restaura la copia de base de datos y archivos antes de repetir. Para un reintento revisado, elimina `storage/app/private/update-20261205.attempted` y, si existe, `storage/framework/down`, y vuelve al paso de comprobación. No elimines `.attempted` después de una actualización exitosa.

Para volver a la versión anterior, restaura ambos respaldos de archivos y la base del mismo momento. Conserva las nuevas imágenes que hayan podido subirse desde el respaldo. Si quedó mantenimiento tras restaurar, elimina únicamente `storage/framework/down` (y `storage/framework/maintenance.php` si existe) desde Administrador de archivos. Retira también las cachés generadas `bootstrap/cache/config.php`, `routes-*.php`, `events.php` y `bootstrap/cache/filament` si pertenecen al código nuevo; no borres la carpeta `bootstrap/cache` completa.

## Referencia

[cPanel: crear un CRON y seleccionar el ejecutable PHP](https://support.cpanel.net/hc/en-us/articles/360053606793-How-to-create-or-edit-cron-jobs-in-the-cPanel-user-interface).

La validación local no acredita la configuración de tu hosting. La publicación queda verificada después de ejecutar estas comprobaciones en bdecostore.com.
