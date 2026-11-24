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

## 5. Las tablas y el servidor

| Clase | Tablas | En el `.sql` del servidor |
|---|---|---|
| Contenido | `sitios`, `versiones_contenido`, `contenidos_sitio`, `tipos_publicacion`, `publicaciones`, `diapositivas`, `media` (`RespaldarContenido::TABLAS`) | Se **sustituyen** enteras |
| Del servidor | `users`, `solicitudes`, `sessions`, `cache*`, `jobs*` (`PrepararServidor::DEL_SERVIDOR`) | Solo se **crean si faltan**; sus columnas nuevas, con `ALTER` idempotente en `database/servidor/cambios-tablas-servidor.sql` |

**Regla de oro:** traer lo del servidor (`sitio:traer-servidor`) **antes** de
generar el `.sql`, y que nadie edite en el panel del servidor entre esa
descarga y la importación.

**Archivos subidos:** en la laptop van a `public/media/` (viajan en git); en el
servidor, a `public/media/servidor/` (git los ignora, vuelven con «Descargar
datos»).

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

## 7. Lista antes de dar por buena una página

- Teléfono (360–430 px), tableta y escritorio.
- Cada texto con su `data-ms-field`; ningún corchete ni texto de prueba a la
  vista.
- Funciona sin JavaScript (el formulario se envía, el carrusel se desliza).
- `php -l` y las pruebas en verde.
