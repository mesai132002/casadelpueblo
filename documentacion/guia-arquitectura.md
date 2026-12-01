# Guía de arquitectura

Lo que hay que saber antes de tocar el código. El uso diario está en el
`README.md`.

## 1. El principio

> **El molde lo controla el código** (rutas, plantillas, CSS, JS).
> **El contenido lo controla el panel** (textos, imágenes, enlaces).
> **Lo que no está marcado, no es editable. A propósito.**

## 2. Las directivas

Marcar un elemento con una directiva lo **declara editable** (lo descubre el
escáner `App\Microsites\BladeSchema` y aparece en el panel) y lo **pinta** con
su valor guardado o con el de fábrica.

| Directiva | Para qué |
|---|---|
| `@msText('clave', 'de fábrica', [opciones])` | Texto en línea: titulares, botones. HTML de formato saneado |
| `@msHtml(…)` | Prosa de bloque: párrafos, listas |
| `@msPlain(…)` | Texto escapado: atributos (`alt`, `aria-label`), rótulos, `<option>` |
| `@msMedia(…)` | `src` de una imagen |
| `@msLink(…)` | `href` de un enlace EXTERNO |

- Las **opciones** (`['group' => 'Portada · Inicio', 'label' => 'Titular']`)
  ponen el apartado y el nombre del campo en el panel.
- El elemento que lo envuelve lleva `data-ms-field="clave"`: es lo que usa la
  vista previa del panel (clic en un texto → su campo) y la **alineación**
  elegida en el panel (`microsite_alineaciones_css()`).
- Los enlaces **internos** (anclas, rutas) no se marcan: nadie puede
  redirigir la navegación del sitio desde el panel.
- **El escáner solo lee claves literales.** Una clave armada con una variable
  se pinta pero no sale en el panel: se declara a mano en
  `modules/casadelpueblo/src/Cms/ContentSchema.php`.
- **Nunca se renombra una clave ya usada**: lo guardado con la vieja se queda
  huérfano, sin ningún error.

## 3. Quién edita qué

| Claves | Pantalla | Rol |
|---|---|---|
| todas | Contenido del sitio (`EditarContenido`) | superadmin |
| `datos.*` (localidades y contacto) | Datos de la Casa (`DatosDeLaCasa`, el mismo editor filtrado) | los dos |
| tabla `publicaciones` | Noticias y actividades | los dos |
| tabla `diapositivas` | Carrusel | los dos |
| tabla `solicitudes` | Solicitudes (solo leer, atender, borrar) | los dos |

Cada editor **guarda y publica solo sus claves**: el admin no puede publicar
por accidente un texto a medias del superadmin.

## 4. Borrador y publicado

`versiones_contenido` tiene dos versiones: el **borrador** (lo que ve la vista
previa firmada, `/vista-previa`) y la **publicada** (lo que ve el público).
«Publicar» copia las claves del editor del borrador a la publicada y limpia la
caché del contenido.

## 5. La base, las tablas y el servidor

**Solo PostgreSQL** (desde el 2026-11-30). La base de trabajo vive en el
servidor PostgreSQL (base `CasaDPueblo`, con sus mayúsculas: en SQL va entre
comillas dobles) y la **comparten** la laptop y el
servidor de pruebas, que vive en una subcarpeta (`/carpeta/casadelpueblo`):
lo que se edita en el panel de una se ve en la otra al momento. Las pruebas
usan otra base, local (`casadelpueblo_test` en 127.0.0.1, `phpunit.xml`), y
nunca tocan la compartida.

| Clase | Tablas | En el `.sql` del servidor |
|---|---|---|
| Contenido | `sitios`, `versiones_contenido`, `contenidos_sitio`, `tipos_publicacion`, `publicaciones`, `diapositivas`, `media`, `archivos` (`RespaldarContenido::TABLAS`) | Se **sustituyen** enteras |
| Del servidor | `users`, `solicitudes`, `sessions`, `cache*`, `jobs*` (`PrepararServidor::DEL_SERVIDOR`) | Solo se **crean si faltan**; sus columnas nuevas, con `ALTER` idempotente en `database/servidor/cambios-tablas-servidor.sql` |

**El `.sql`** (`sitio:servidor`) es PostgreSQL, va en una transacción y se
importa con `psql -v ON_ERROR_STOP=1 -f …`. La estructura sale de las
migraciones en modo «pretend» (`App\Respaldo\EsquemaSql`); las filas, de la
base; las claves ajenas hacia `users` van `NOT VALID`. Con la base compartida
sirve para **crearla** (o rehacerla); el día a día es solo `git pull`.

**Regla de oro (si alguna vez hay dos bases):** traer lo del servidor
(`sitio:traer-servidor`) **antes** de generar el `.sql`, y que nadie edite en el
panel del servidor entre esa descarga y la importación.

**Archivos subidos:** en la tabla `archivos` (disco `public` con driver `base`,
`App\Archivos\DiscoEnLaBase`), servidos por `/media/{ruta}`
(`MedioController`). La dirección lleva la subcarpeta de `APP_URL` delante
(`/carpeta/casadelpueblo/media/…`) y nunca `http(s)://`. Los temporales de
las subidas van al disco `local` (`config/livewire.php`), para poder
comprimirlos antes de guardarlos. Lo subido en un servidor con
`APP_ENV=production` va bajo `servidor/…` (solo es un prefijo de la ruta).

## 6. Trampas conocidas

- **«No se ve» casi nunca es un error:** es un valor que no está llegando. Una
  ruta que pinta contenido sin `ResolveActiveMicrosite` enseña los valores de
  fábrica sin avisar.
- **`@else@msPlain(…)` no compila la segunda directiva** (Blade necesita un
  espacio o un salto de línea antes de `@`). Cada directiva en su línea.
- **Un `@php(…)` de una línea antes de un `@endphp`** se traga media plantilla.
  En un archivo, o bloques `@php … @endphp`, o de una línea, no mezclados.
- **El lector tiene que ser el del cajón:** los textos se guardan en el cajón
  `es` y se leen con `microsite_plain/text/html`; enlaces, imágenes, números y
  casillas en `_` y se leen con `microsite_url/media/neutro`.
- **Vacío = de fábrica.** Una casilla se redacta en negativo («esconder»).
- **Caché del servidor:** nunca `config:cache`; `bootstrap/cache-vigente.php`
  tira las cachés viejas después de un pull.
- **PostgreSQL no es MySQL:** `LIKE` sobre una columna `json` da error (se
  compara `CAST(col AS TEXT)`); `LIKE` distingue mayúsculas (`ILIKE` no);
  un booleano no se compara con `1`; las claves ajenas no se apagan sin ser
  superusuario (por eso los `.sql` vacían al revés y llenan al derecho).

## 7. Lista antes de dar por buena una página

- Teléfono (360–430 px), tableta y escritorio; tema claro y oscuro.
- Cada texto con su `data-ms-field`; ningún corchete ni texto de prueba a la
  vista.
- Funciona sin JavaScript (el formulario se envía, el carrusel se desliza).
- `php -l` y las pruebas en verde.

## 8. El diseño del sitio

Desde noviembre de 2026 el sitio usa el diseño elegido en el laboratorio
(§9): letras «Plaza» (Alegreya + Atkinson Hyperlegible), los colores de
siempre y las clases `cp-` de la muestra.

| Qué | Dónde |
|---|---|
| El molde (letras, barra, pie, visor) | `layouts/app.blade.php`, `partials/barra`, `partials/pie` |
| La portada, sección por sección | `inicio.blade.php` + `partials/carrusel`, `partials/hoy`, `partials/formulario` |
| Noticias (listado y ficha) | `noticias/index`, `noticias/show`, `partials/noticia-tarjeta` |
| Los íconos | `partials/icono` (`@include('sitio::partials.icono', ['i' => 'pin'])`) |
| Estilos | `public/css/casadelpueblo.css` (teléfono primero; cortes en 700 y 1080 px) |
| Lo que se mueve | `public/js/casadelpueblo.js` (formulario en pasos, menú, carrusel, visor, «Hoy», «Contáctanos») |
| Menú, WhatsApp, contacto, «Hoy» | `src/View/DatosDelSitio.php` (se engancha a las PÁGINAS, no a las parciales) |

- **Textos partidos:** el titular grande (la última palabra va subrayada) y
  las palabras clave se parten antes de pintarse, así que el escáner no los
  ve: se declaran a mano en `ContentSchema::camposDeLaPortada()`.
- **Un texto que sale varias veces** (el nombre, el lugar, los rótulos del
  menú) se declara con su directiva UNA vez y en los demás sitios se lee con
  `microsite_text()` / `microsite_plain()` sin valor de fábrica.
- **Los avisos de «falta este dato»** del formulario son los de
  `SolicitudRequest::messages()`: «Siguiente» no deja pasar un paso incompleto
  y, si el servidor rechaza algo, el formulario vuelve al paso de ese campo.
- **Sin JavaScript:** el menú baja a las secciones del pie (`#secciones`), los
  tres pasos se ven seguidos y se envían, el carrusel enseña su primera
  imagen, y una localidad o «Contáctanos» son anclas normales.
- **Tema oscuro:** sigue al del teléfono o la computadora
  (`prefers-color-scheme`). El texto pequeño de acento usa `--guinda-texto`
  (oro en oscuro) y los rellenos con texto blanco `--guinda-relleno`.
- **El aviso de obra** (`construccion.blade.php`) pone `@section('obra')`: la
  barra sale sin menú y el pie sin secciones ni enlaces.
- **Los colores** se cambian en panel → Superadmin → Apariencia
  (`/admin/apariencia`, `app/Filament/Pages/Apariencia.php`). Los guarda
  `CasaDelPueblo\Sitio\Cms\Paleta` en `sitios.ajustes['paleta']` y el molde
  los emite como variables justo después de la hoja (nada con los de
  fábrica). **Un color nuevo en la hoja va siempre por variable** (`var(--oro)`,
  nunca `#D8B56D`), o no seguirá a Apariencia.

## 9. El laboratorio de diseño (`/experimentar-diseno`)

> **Su diseño ya está en el sitio (§8).** El laboratorio y su muestra siguen
> en pie solo para comparar; se pueden borrar (ver el final de esta sección).
> El sitio no comparte nada con ellos: ni vistas, ni hoja, ni guion.

Una página de trabajo para elegir otro diseño de la portada **antes** de tocar
la de verdad: la portada completa con la propuesta A de cada sección y, debajo,
cada sección con sus alternativas (A, B, C), con los colores de siempre y tres
parejas de letras para comparar.

- **Puerta cerrada:** solo con sesión del panel (`SitioController::laboratorio`;
  sin sesión, al login de `/admin`). Se llega por el menú del panel →
  «Laboratorio de diseño», que la abre en otra pestaña. `noindex`, fuera del
  sitemap, y existe aunque el sitio esté en obra.
- **Aislado:** su vista (`laboratorio.blade.php` + `laboratorio/*.blade.php`),
  su hoja (`laboratorio.css`, clases `lab-` y `cp-`) y su guion
  (`laboratorio.js`). No carga `casadelpueblo.css` y el sitio no carga los
  suyos. Su formulario no tiene `action` y el guion lo detiene.
- **Lee, no declara:** los textos salen de las claves de la portada con
  `microsite_text()` / `microsite_plain()` (nunca con las directivas), así que
  no añade ni un campo al panel. Lo que una propuesta necesita y no existe
  lleva la clase `lab-nuevo` (subrayado de puntos).
- **Responde al marco, no a la pantalla:** cada propuesta vive en un marco que
  es contenedor (`container: marco`) y usa `@container` (cortes en 700 y
  1080 px). Al pasar una propuesta al sitio, sus `@container` se vuelven
  `@media` con los mismos números, y sus clases `cp-` deben entrar después de
  las reglas generales de `casadelpueblo.css` (`section`, `h2`, `form`, `nav`…),
  que hoy pisarían algunas.
- **La muestra** (`/experimentar-diseno/muestra`, `laboratorio-muestra.blade.php`)
  es la portada con lo ELEGIDO, a todo el ancho (el marco ocupa la pantalla, así
  que sus `@container` responden como `@media`). Usa las mismas parciales; las
  variantes elegidas con un retoque llevan una bandera en el `@include`
  (`'conHoy' => true` en Noticias A, `'otraVia' => true` en Escúchanos A) o su
  propia parcial (`portada-elegida`). Los datos de las dos páginas los arma
  `SitioController::paginaDeTrabajo()`.
- **Las noticias de muestra** (`/experimentar-diseno/muestra/noticias` y
  `…/noticias/{slug}`) usan el mismo molde (`laboratorio-muestra-base.blade.php`).
  Las vistas no escriben las rutas de las noticias: usan `$urlNoticias` y
  `$urlNoticia($noticia)`, que en el laboratorio son las del sitio y en las
  muestras las de muestra. Entre muestras se navega de verdad; un `#ancla` que no
  está en la página lleva a la portada de muestra (`data-lab-inicio`).
- **Colores en tema oscuro:** el guinda claro del sitio (`#d6475d`) da 4.0:1
  sobre el fondo oscuro, que no alcanza para texto pequeño. Las propuestas
  separan dos papeles sin añadir colores: `--guinda-relleno` (fondos con texto
  blanco: sigue `#A71930`, 7.4:1) y `--guinda-texto` (texto pequeño de acento:
  guinda en claro, oro en oscuro). Al pasar el diseño al sitio, `casadelpueblo.css`
  debe adoptar los dos papeles: hoy su `.news__tipo` y sus avisos de error en
  oscuro tienen el mismo problema.
- **Borrarlo** es quitar la ruta, `SitioController::laboratorio()`, la vista y
  su carpeta, la hoja, el guion, la entrada del panel y
  `tests/Feature/LaboratorioTest.php` (y, con él, las muestras: sus rutas, sus
  vistas `laboratorio-muestra*`, `muestra()`, `muestraNoticias()`,
  `muestraNoticia()` y su entrada del panel).
