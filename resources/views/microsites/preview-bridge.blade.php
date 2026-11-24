{{--
    El puente de la vista previa.

    Se inyecta ANTES de </body> y SOLO en las rutas de vista previa (lo hace
    MicrositePreviewMode), así que el sitio público nunca lleva este código.

    Qué hace:
      1. Marca con un contorno los elementos editables al pasar el ratón, para
         que se vea de un vistazo qué se puede cambiar y qué no.
      2. Al hacer clic en uno, avisa al editor por BroadcastChannel para que
         salte a su campo. Las dos pestañas son del mismo origen, así que no
         hace falta nada más.
      3. Escucha del editor la señal contraria: al enfocar un campo, resalta su
         elemento y lo trae a la vista.

    LA OTRA MITAD DE ESTO VIVE EN resources/views/filament/pages/editar-contenido.blade.php,
    y hasta la tercera ronda de cambios no existía: este archivo mandaba su
    mensaje «elegido» y no lo escuchaba nadie. Ahora el editor lo recibe, abre la
    pestaña de esa página, despliega su apartado, trae el campo a la vista y le
    da el foco.

    CONSECUENCIA QUE CONVIENE SABER: dentro de la vista previa, pulsar una
    entrada del menú YA NO NAVEGA — selecciona el campo de su rótulo, porque los
    rótulos del menú pasaron a ser editables. Para cambiar de página en la vista
    previa se cambia de pestaña en el panel, y la vista previa va detrás. Es el
    mismo trato que con cualquier otro elemento editable: dentro de la vista
    previa se EDITA, no se navega.

    El enganche es el atributo data-ms-field="pagina.seccion.campo", que se
    escribe A MANO en el blade. CONSECUENCIA PRÁCTICA PARA QUIEN MAQUETA:
    cualquier elemento que deba poder elegirse desde la vista previa —incluidos
    los botones solo con icono— necesita ese atributo, o sencillamente no se
    puede seleccionar con el ratón.

    Este puente es más corto que el de disfrutacms a propósito: allí también
    empareja por texto visible cuando falta el atributo, y esa heurística es la
    fuente de la mitad de sus rarezas. Aquí, si falta el atributo, no pasa nada:
    el elemento no es seleccionable y se ve enseguida que hay que ponérselo.
--}}
<style>
    [data-ms-field] {
        outline: 1px dashed transparent;
        outline-offset: 3px;
        transition: outline-color .12s ease, background-color .12s ease;
    }

    [data-ms-field]:hover {
        outline-color: rgba(221, 179, 4, .9);
        cursor: pointer;
    }

    [data-ms-field].ms-elegido {
        outline: 2px solid #DDB304;
        background-color: rgba(221, 179, 4, .12);
    }

    /* El aviso de que esto es un borrador. Fijo y pequeño: tiene que estar
       siempre a la vista para que nadie confunda la vista previa con el sitio
       publicado, pero sin tapar lo que se está revisando. */
    .ms-aviso {
        position: fixed;
        left: 12px;
        bottom: 12px;
        z-index: 9999;
        padding: 7px 12px;
        border-radius: 3px;
        background: #04173A;
        color: #fff;
        font-family: 'IBM Plex Mono', monospace;
        font-size: 11px;
        letter-spacing: .1em;
        text-transform: uppercase;
        box-shadow: 0 6px 20px rgba(0, 0, 0, .35);
        pointer-events: none;
    }

    .ms-aviso::before {
        content: '';
        display: inline-block;
        width: 6px;
        height: 6px;
        margin-right: 8px;
        border-radius: 50%;
        background: #DDB304;
        vertical-align: middle;
    }
</style>

<div class="ms-aviso">Borrador · vista previa</div>

<script>
    (function () {
        'use strict';

        var clave = @json($clave);
        var canal = null;

        // BroadcastChannel no está en todos los navegadores. Sin él, la vista
        // previa sigue funcionando entera: solo pierde la sincronía con el
        // formulario, que es una comodidad y no un requisito.
        if ('BroadcastChannel' in window) {
            canal = new BroadcastChannel('ms-preview-' + clave);
        }

        var elegido = null;

        function elige(elemento) {
            if (elegido) {
                elegido.classList.remove('ms-elegido');
            }

            elegido = elemento;

            if (elegido) {
                elegido.classList.add('ms-elegido');
            }
        }

        // Vista previa → editor: un clic en un elemento editable pide al
        // formulario que salte a su campo.
        document.addEventListener('click', function (evento) {
            var elemento = evento.target.closest('[data-ms-field]');

            if (!elemento) {
                return;
            }

            // Dentro de la vista previa no se navega por accidente: un clic
            // sobre una tarjeta enlazada tiene que elegir el campo, no abrir la
            // publicación.
            evento.preventDefault();

            elige(elemento);

            if (canal) {
                canal.postMessage({ tipo: 'elegido', clave: elemento.getAttribute('data-ms-field') });
            }
        }, true);

        // Editor → vista previa: al enfocar un campo, se resalta su elemento y
        // se trae a la vista.
        if (canal) {
            canal.onmessage = function (mensaje) {
                var datos = mensaje.data || {};

                if (datos.tipo !== 'resaltar' || !datos.clave) {
                    return;
                }

                var elemento = document.querySelector('[data-ms-field="' + datos.clave + '"]');

                if (!elemento) {
                    return;
                }

                elige(elemento);
                elemento.scrollIntoView({ block: 'center', behavior: 'smooth' });
            };
        }
    })();
</script>
