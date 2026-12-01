# La Casa del Pueblo · sitio web

Sitio público de **una sola página** para un espacio de atención, orientación y
participación comunitaria en Paso de Ovejas, Veracruz, con un **panel de
administración** (`/admin`) desde el que se edita todo lo que se ve.

- **Portada:** presentación, carrusel de imágenes, «Quiénes somos», «Atención
  ciudadana», «Gestión comunitaria» (localidades), «Noticias y actividades»,
  «Contacto» y, al final, el formulario «Queremos escucharte».
- **Noticias y actividades:** listado (`/noticias`) y ficha de cada una
  (`/noticias/{dirección}`), con enlace corto opcional (`/{atajo}`).
- **Formulario:** guarda cada solicitud en la base (con su consentimiento) y,
  si hay número de WhatsApp configurado, abre WhatsApp con el mensaje listo.
  Captcha y aviso por correo **listos para encenderse** desde el `.env`.

## Tecnología

| | |
|---|---|
| PHP | **8.4** (fijado en `composer.json` → `config.platform.php`) |
| Framework | Laravel 13 · panel Filament 5 |
| Base de datos | **PostgreSQL** (solo PostgreSQL). Las imágenes y los PDF subidos también viven en la base (tabla `archivos`) |
| Front | Blade, CSS y JavaScript propios. **Sin npm, sin Vite, sin Tailwind**: lo que se clona es lo que se sirve |

## Cómo está organizado

```
app/                    motor de contenido, panel (Filament), comandos
  Microsites/           el motor: directivas @ms*, resolutor y escáner de plantillas
  Filament/             las pantallas del panel
  Console/Commands/     sitio:respaldar · sitio:servidor · sitio:traer-servidor…
modules/casadelpueblo/  EL SITIO: plantillas, CSS, JS, imágenes y su manifiesto de campos
database/
  migrations/           la estructura
  respaldos/            contenido.json: el contenido editable (lo escribe sitio:respaldar)
  servidor/             casadelpueblo.sql: lo que crea o rehace la base del servidor
  muestras/             los dibujos de ejemplo del carrusel (los copia MuestraSeeder a la base)
```

**Los archivos subidos no están en una carpeta:** el disco `public` de Laravel
guarda sus bytes en la tabla `archivos` (`App\Archivos\DiscoEnLaBase`) y la
ruta `/media/{ruta}` los sirve. Así, dos instalaciones que comparten la misma
base ven las mismas imágenes sin copiar nada.

**El molde es código, el contenido es panel.** Cada texto de las plantillas va
marcado con una directiva (`@msText`, `@msHtml`, `@msPlain`, `@msMedia`,
`@msLink`…): eso lo vuelve editable en el panel y lo pinta con su valor
guardado, o con el de fábrica si nadie lo ha cambiado. Lo que no está marcado
no es editable, a propósito.

## Los dos perfiles del panel

| Perfil | Qué hace |
|---|---|
| **superadmin** | Todo: cualquier texto del sitio y su alineación (**Contenido del sitio**, con vista previa al lado, «Guardar borrador» y «Publicar»), las cuentas y la descarga de datos del servidor. |
| **admin** | Llena el sitio con datos útiles: **Datos de la Casa** (localidades, dirección, horarios, WhatsApp, Facebook, correo, responsable), **Carrusel**, **Noticias y actividades** y **Solicitudes**. |

## Instalar en una máquina de desarrollo

Requisitos: PHP 8.4 (por ejemplo con Laravel Herd) con `pdo_pgsql`, Composer y PostgreSQL.

```bash
git clone <este repositorio> casadelpueblo
cd casadelpueblo
composer install
cp .env.example .env          # y cambiar las líneas marcadas «LOCAL» (y DB_* si usas otra base)
php artisan key:generate
php artisan migrate --seed    # base nueva: sitio, dos cuentas de arranque y contenido de muestra
```

Las pruebas usan SIEMPRE una base local aparte (`casadelpueblo_test` en
127.0.0.1, ver `phpunit.xml`): créala una vez y pon su usuario y contraseña en
un `.env.testing` (copia del `.env`; no va en git).

Las dos cuentas de arranque son `superadmin@casadelpueblo.test` y
`admin@casadelpueblo.test`, con la contraseña de `ADMIN_PASSWORD` del `.env`.
Cámbialas en el panel → Cuentas.

En una máquina que ya tiene el repositorio, después de cada `git pull`:

```bash
composer install
php artisan migrate
php artisan sitio:restaurar   # carga database/respaldos/contenido.json
php artisan optimize:clear
```

## Publicar en el servidor

El servidor **no corre comandos** de mantenimiento: ni Composer ni Artisan.
Por eso `vendor/` viaja en el repositorio y la base se crea (o se rehace) con un
solo `.sql` de PostgreSQL. Si el servidor y la máquina de desarrollo comparten
la base, después de crearla basta con `git pull`.

**En la máquina de desarrollo, antes de cada push:**

```bash
php artisan sitio:traer-servidor <archivo>   # lo corregido en el panel del servidor (Descargar datos)
php artisan sitio:respaldar                  # database/respaldos/contenido.json
php artisan sitio:servidor                   # database/servidor/casadelpueblo.sql
php -d memory_limit=1G vendor/phpunit/phpunit/phpunit
git add . && git commit -m "…" && git push
```

**En el servidor, cada vez:**

```bash
git pull
psql -h HOST -U USUARIO -d BASE -v ON_ERROR_STOP=1 -f database/servidor/casadelpueblo.sql
```

El `.sql` sirve igual en una base **vacía** que en la que ya está en uso, y se
puede importar dos veces: sustituye las tablas de contenido (con las imágenes)
y solo **crea si faltan** las del servidor (cuentas, solicitudes, sesiones),
sin tocar sus datos. Va todo en una transacción.

**Solo la primera vez:** el `.env` del servidor (copia de `.env.example` con
sus líneas vacías llenas), el `DocumentRoot` apuntando a `public/`, PHP 8.4 y
permiso de escritura en `storage/` y `bootstrap/cache/`. Las
cuentas del panel se generan con `php artisan sitio:servidor --usuarios`
(`database/servidor/usuarios.sql`, que **no** va en git) y se importan aparte.

## Datos personales

Las solicitudes del formulario son datos de terceros: no viajan en git, ni en
el respaldo, ni en el `.sql` del servidor; «Descargar datos» solo las incluye
si se marca a propósito; y se borran solas pasado `SOLICITUDES_MESES`
(`php artisan sitio:depurar-solicitudes`).

## Encender el captcha o el aviso por correo

- **Captcha:** escribir `RECAPTCHA_SITE_KEY` y `RECAPTCHA_SECRET_KEY` (o las de
  Turnstile) en el `.env`. El formulario lo pide solo; sin llaves no aparece.
- **Correo:** llenar las líneas `MAIL_*` y `SITIO_CORREO_AVISOS`. Cada solicitud
  llega también por correo; sin buzón se guarda igual.
