# Actualizar bdecostore.com — entrega del 10 de diciembre de 2026

Usa únicamente los archivos de `deployment/updates/20261210/`. Esta entrega actualiza tu instalación existente sin terminal; no necesitas npm ni Composer en cPanel.

## Qué incluye

- Marca BD, editor visual TipTap para títulos, formatos por palabras y títulos/textos superiores opcionales.
- Dirección y enlace editables en Contacto, compartidos con el pie de página.
- Envíos y devoluciones administrable en `/envios-y-devoluciones`; `/ayuda` redirige a ella.
- Banner con enlace e imagen móvil, textos editables y corrección del carrito por talla.
- Imágenes estáticas organizadas en `images/` por sección.

Las condiciones de envío respetan los límites literales que confirmaste: 1 a 3 días laborables, S/12 para pedidos inferiores a S/59.99 y gratis para pedidos superiores a S/60.00. Las devoluciones contemplan 28 días, productos sin usar y empaque original, reembolso en 7 días tras aprobación y sin cambios. Se pueden editar desde el panel.

## 1. Respalda y comprueba PHP

Descarga una copia de la base de datos desde phpMyAdmin y un respaldo de las dos carpetas, incluidos archivos ocultos. Guarda las copias fuera del dominio. Haz la actualización en horario de poco tráfico: entre la extracción del backend y las migraciones puede haber errores temporales.

| Paquete | Extraer directamente dentro de |
| --- | --- |
| `backend-actualizacion.zip` | `/home1/emesmaco/bd-socks-app` |
| `frontend-actualizacion.zip` | `/home1/emesmaco/bdecostore.com` |

No elimines las carpetas existentes. Conserva `.env`, `APP_KEY`, base de datos, usuarios, `storage` privado y `bdecostore.com/storage`. No importes ningún SQL de instalación ni generes otra APP_KEY.

Selecciona PHP **8.4, como mínimo 8.4.1**, para el dominio. El CRON debe usar también PHP 8.4. El ejemplo usa `/usr/local/bin/ea-php84`; si tu proveedor utiliza otra ruta para PHP CLI 8.4, sustitúyela en los dos comandos de esta guía. La versión del dominio no determina automáticamente la del CRON.

## 2. Sube el backend

1. Activa **Mostrar archivos ocultos** en Administrador de archivos.
2. Sube y extrae `backend-actualizacion.zip` dentro de `/home1/emesmaco/bd-socks-app`, reemplazando coincidencias. Debe quedar `bd-socks-app/update-cpanel.php`, sin otra carpeta anidada.
3. Espera a que termine toda la extracción antes de crear el CRON. El paquete incluye `vendor` de producción.
4. Conserva `storage` y `bootstrap/cache`; deben permitir escritura. Permisos habituales: carpetas 755 y archivos 644.
5. Elimina el ZIP privado una vez extraído.

Edita el `.env` existente y comprueba estos valores, conservando tus datos MySQL y APP_KEY:

```dotenv
APP_NAME="BD"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://bdecostore.com
FRONTEND_URL=https://bdecostore.com
PUBLIC_UPLOADS_IN_WEBROOT=true
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=sync
```

Cambiar APP_NAME puede hacer que tengas que iniciar sesión de nuevo. No copies el `.env` local al hosting.

## 3. Ejecuta primero la comprobación por CRON

En cPanel → **Trabajos de cron**, selecciona cada 5 minutos (`*/5 * * * *`). Pega solo lo siguiente en **Comando**:

```sh
/usr/local/bin/ea-php84 /home1/emesmaco/bd-socks-app/update-cpanel.php --check >> /home1/emesmaco/bd-socks-app/storage/logs/update-20261210.log 2>&1
```

Tras una ejecución, abre `bd-socks-app/storage/logs/update-20261210.log` con Administrador de archivos. Debe terminar en **PRECOMPROBACION OK**. Es normal ver migraciones pendientes: todavía no se ha cambiado la base.

El script comprueba versión y extensiones PHP, conexión MySQL, tablas existentes, carpetas y ubicación pública de imágenes. Si no aparece el log, revisa el ejecutable PHP del CRON con el proveedor. Si falta una extensión, actívala para PHP web y CLI. Si señala configuración antigua, retira únicamente el archivo generado `bd-socks-app/bootstrap/cache/config.php` y repite la comprobación.

## 4. Aplica las migraciones

Cuando la comprobación pase, edita **el mismo CRON** y sustituye `--check` por `--run`:

```sh
/usr/local/bin/ea-php84 /home1/emesmaco/bd-socks-app/update-cpanel.php --run >> /home1/emesmaco/bd-socks-app/storage/logs/update-20261210.log 2>&1
```

El script pone Laravel en mantenimiento, limpia cachés, reconstruye el registro de paquetes y ejecuta solo las migraciones pendientes. Conserva tus usuarios, imágenes y demás datos. La migración de marca reemplaza BD SOCKS por BD en contenido editorial; no reemplaza todo el contenido con la base local.

Debe terminar con **ACTUALIZACION COMPLETADA** y crear `storage/app/private/update-20261210.done`. Entonces **elimina el CRON**. El marcador impide repetir una actualización completada. Este marcador es distinto de los del 5 y 9 de diciembre, por lo que funciona aunque ya instalaste esas versiones. No necesitas un CRON permanente para estas funcionalidades.

No ejecutes `migrate:fresh`, seeders ni importaciones de SQL.

## 5. Sube el frontend

Extrae `frontend-actualizacion.zip` directamente dentro de `/home1/emesmaco/bdecostore.com`, reemplazando coincidencias. Deben quedar `index.html`, `assets/`, `images/`, `css/`, `js/` y `fonts/`, sin una carpeta adicional `dist`.

Conserva el `index.php`, `.htaccess` y `storage` existentes: no se incluyen en el ZIP. El `index.php` público debe seguir apuntando a `/home1/emesmaco/bd-socks-app` y usar `$app->usePublicPath(__DIR__)`, como en la instalación original. Conserva también el bloque PHP que cPanel agrega al `.htaccess`.

Elimina el ZIP público inmediatamente después de extraerlo. Mantén los assets antiguos durante la actualización para las pestañas abiertas. Las imágenes antiguas sueltas en el hosting pueden quedar temporalmente; la nueva web utiliza las carpetas de `images/`. No borres `storage`: ahí están las imágenes cargadas desde el panel.

## 6. Verifica la tienda

Abre en una ventana privada:

- `/`, `/catalogo` y `/envios-y-devoluciones`, también con recarga directa. `/ayuda` debe redirigir.
- `/api/content`: productos, textos y formatos en JSON con URLs de imágenes correctas.
- `/admin`: entra con tu usuario actual y comprueba productos, imágenes y tiendas.
- **Textos de secciones → Portada principal**: abre el editor, prueba negrita en una palabra y comprueba que un texto superior vacío se oculta. Restaura cualquier edición de prueba.
- **Textos de secciones → Contacto**: dirección y enlace se muestran en Contacto y footer.
- **Textos de secciones → Envíos y devoluciones**: tarifas, plazos, condiciones y correo de administración editables.
- Banner de campaña: enlace, imagen móvil y activación. Prueba una carga de imagen.
- Carrito: cantidades independientes para distintas tallas y pedido por WhatsApp.

Si todo está bien, elimina `update-cpanel.php`. Conserva el log privado, los marcadores y los respaldos.

## Si falla

Elimina el CRON y revisa el log de actualización y `storage/logs/laravel.log`. Si falla después de activar mantenimiento, se conserva para revisar el error; no se repite automáticamente un intento incompleto.

Corrige la causa antes de reintentar. Un corte durante una migración MySQL puede dejar cambios parciales: revisa tablas, columnas y `migrations` con phpMyAdmin. Si no coinciden, restaura la base y archivos respaldados antes de repetir. No borres tablas para resolver el error.

Para un reintento ya revisado, elimina `storage/app/private/update-20261210.attempted` y, si existe, `storage/framework/down`; vuelve a la comprobación. No borres el marcador tras una actualización exitosa.

Para volver a la versión anterior, restaura los respaldos de archivos y base del mismo momento, preservando las nuevas imágenes que hayan podido subirse después. Si queda mantenimiento, retira únicamente `storage/framework/down` y `storage/framework/maintenance.php` si existe. Retira las cachés generadas `bootstrap/cache/config.php`, `routes-*.php`, `events.php` y `bootstrap/cache/filament` si corresponden al código nuevo; conserva la carpeta `bootstrap/cache`.

Referencia: [cPanel: crear un CRON y elegir PHP](https://support.cpanel.net/hc/en-us/articles/360053606793-How-to-create-or-edit-cron-jobs-in-the-cPanel-user-interface).

Esta entrega se valida localmente. La configuración y el resultado real en tu hosting se confirman después de subirla y completar los pasos anteriores.
