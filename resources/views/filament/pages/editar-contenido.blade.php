<x-filament-panels::page>
    {{--
        Formulario a la izquierda, vista previa a la derecha.

        La vista previa apunta a la URL FIRMADA del borrador, así que enseña
        exactamente lo que se publicaría, con el mismo CSS y el mismo JavaScript
        que el sitio real. No es una simulación: es el sitio.

        En pantallas estrechas las dos columnas se apilan y la vista previa baja,
        porque en un portátil de 13" partir la pantalla deja el formulario
        inservible.

        ─────────────────────────────────────────────────────────────────────
        EL PUENTE DE DOS SENTIDOS (punto 2 del encargo)
        ─────────────────────────────────────────────────────────────────────
        Las dos mitades hablan por BroadcastChannel, que llega igual al iframe
        de aquí al lado y a la pestaña que se abre aparte, porque las tres son
        del mismo origen.

            VISTA PREVIA → PANEL   Pulsar un elemento del sitio abre su pestaña,
                                   despliega su apartado, lo trae a la vista y
                                   le da el foco. Se acabó el «¿dónde se cambia
                                   esto?».
            PANEL → VISTA PREVIA   Enfocar un campo resalta su elemento en el
                                   sitio y lo trae a la vista. Y cambiar de
                                   pestaña manda la vista previa a esa página.

        El enganche es la misma clave en los dos lados: `data-ms-clave` en el
        panel (lo pone EditarContenido) y `data-ms-field` en el sitio (lo
        escribe el blade). Si a un elemento del sitio le falta su
        `data-ms-field`, sencillamente no es seleccionable — y eso se ve
        enseguida, que es justo lo que se quería.
    --}}
    <div class="ms-editor">
        <div class="ms-editor__formulario">
            {{ $this->form }}
        </div>

        <aside class="ms-editor__preview">
            <div class="ms-editor__barra">
                <span class="ms-editor__rotulo">Vista previa del borrador</span>

                <button type="button" class="ms-editor__recargar" onclick="msRecargarVistaPrevia()">
                    Recargar
                </button>
            </div>

            {{--
                wire:ignore Y ES IMPRESCINDIBLE. Sin él, Livewire vuelve a pintar
                el iframe en cada repintado del formulario —y con campos
                reactivos eso ocurre a cada rato—, así que la vista previa se
                recargaría sola mientras alguien escribe y perdería su posición
                de desplazamiento en cada tecla. Con wire:ignore, el único que
                toca el `src` es el JavaScript de abajo, y solo cuando toca.
            --}}
            <iframe
                wire:ignore
                id="msVistaPrevia"
                title="Vista previa del borrador del sitio"
                src="{{ $this->urlDeVistaPrevia() }}"
                loading="lazy"
            ></iframe>
        </aside>
    </div>

    @push('scripts')
        <script>
            /*
             * Recargar la vista previa después de guardar.
             *
             * Se le vuelve a poner el MISMO src en vez de usar
             * contentWindow.location.reload(): la URL va firmada y temporal, y
             * un reload la volvería a pedir tal cual, que es lo que se quiere;
             * pero si la firma ya caducó, reasignar el src deja que el servidor
             * responda su 403 con el mensaje legible en lugar de una pantalla en
             * blanco sin explicación.
             */
            function msRecargarVistaPrevia() {
                var marco = document.getElementById('msVistaPrevia');

                if (marco) {
                    marco.src = marco.src;
                }
            }

            /*
             * EN `window` Y NO EN `document`, y no es indiferente: Livewire
             * despacha sus eventos sobre `window`, y un evento despachado en
             * `window` NO baja hasta `document` — window es el nodo de arriba.
             * Escuchando en document, este oyente no se disparaba nunca y
             * «Guardar borrador» dejaba la vista previa con lo de antes hasta
             * que alguien pulsaba «Recargar» a mano.
             */
            window.addEventListener('ms-recargar-vista-previa', msRecargarVistaPrevia);

            /*
             * ─────────────────────────────────────────────────────────────
             * EL PUENTE
             * ─────────────────────────────────────────────────────────────
             * Se envuelve en una función que se llama UNA vez, con un guardia:
             * este bloque puede volver a inyectarse si Livewire repinta la
             * página, y dos puentes escuchando el mismo canal responderían dos
             * veces a cada clic.
             */
            (function () {
                'use strict';

                if (window.msPuenteMontado) {
                    return;
                }

                window.msPuenteMontado = true;

                var clave = @json(\CasaDelPueblo\Sitio\Providers\SitioServiceProvider::CLAVE);

                // Clave del manifiesto => { pagina, grupo }. Lo calcula el
                // servidor: con la pestaña como propiedad de Livewire, los
                // campos de las pestañas cerradas NO están en el DOM, así que
                // buscarlos ahí no serviría de nada.
                var mapa = @json($this->mapaDeCampos());

                // El id del componente de Livewire, escrito por el servidor. Se
                // pasa explícito en vez de rastrearlo por el DOM: este bloque se
                // imprime en la pila de scripts del layout, donde el primer
                // [wire:id] que hay puede ser el de otro componente del panel.
                var idComponente = @json($this->getId());

                // BroadcastChannel no está en todos los navegadores. Sin él, el
                // panel y la vista previa siguen funcionando enteros: solo
                // pierden la sincronía, que es una comodidad y no un requisito.
                var canal = ('BroadcastChannel' in window)
                    ? new BroadcastChannel('ms-preview-' + clave)
                    : null;

                var marco = function () {
                    return document.getElementById('msVistaPrevia');
                };

                /* ---------------------------------------------------------
                   PANEL → VISTA PREVIA
                   --------------------------------------------------------- */

                // Cambiar de pestaña manda la vista previa a esa página. La
                // dirección la calcula el servidor (EditarContenido::updatedPagina),
                // porque va firmada y solo él puede firmarla.
                window.addEventListener('ms-ir-a-pagina', function (evento) {
                    var destino = (evento.detail && evento.detail.url)
                        || (Array.isArray(evento.detail) && evento.detail[0] && evento.detail[0].url);

                    var m = marco();

                    if (m && destino) {
                        m.src = destino;
                    }
                });

                /*
                 * Tocar un campo del panel resalta su elemento en el sitio.
                 *
                 * SE ESCUCHAN DOS COSAS, Y HACEN FALTA LAS DOS:
                 *
                 *   focusin   cubre el teclado (llegar al campo tabulando) y el
                 *             clic dentro de una caja de texto.
                 *   pointerdown  cubre lo que `focusin` NO da: pulsar la
                 *             ETIQUETA de un campo, su texto de ayuda, o el
                 *             recuadro de una imagen — sitios que no reciben el
                 *             foco y donde, sin embargo, quien edita está
                 *             señalando ese campo igual de claro.
                 *
                 * Era la mitad que faltaba del punto 2: el salto funcionaba de
                 * la vista previa al panel, y del panel a la vista previa solo
                 * si se acertaba a hacer clic dentro del control.
                 *
                 * Los dos oyentes van sobre el DOCUMENTO y no campo a campo: los
                 * campos aparecen y desaparecen cada vez que Livewire repinta, y
                 * un oyente por campo habría que volver a colgarlo cada vez.
                 * `focusin` burbujea; `focus`, no — de ahí que sea ése.
                 */
                function avisaALaVistaPrevia(evento) {
                    var contenedor = evento.target.closest('[data-ms-clave]');

                    if (!contenedor || !canal) {
                        return;
                    }

                    var clave = contenedor.getAttribute('data-ms-clave');

                    /* No se repite el aviso del campo en el que ya estamos: con
                       los dos oyentes, un solo clic dispara pointerdown y
                       focusin seguidos, y la vista previa haría dos veces el
                       mismo desplazamiento suave — que se ve como un tirón. */
                    if (clave === ultimaClaveAvisada) {
                        return;
                    }

                    ultimaClaveAvisada = clave;

                    canal.postMessage({ tipo: 'resaltar', clave: clave });
                }

                var ultimaClaveAvisada = null;

                document.addEventListener('focusin', avisaALaVistaPrevia);
                document.addEventListener('pointerdown', avisaALaVistaPrevia);

                /*
                 * Pulsar la cabecera de un APARTADO lleva la vista previa a su
                 * primer campo. Es lo que convierte el índice de la izquierda en
                 * una tabla de contenidos del sitio: se abre «Conócenos ·
                 * Contacto» y el marco de al lado baja hasta el bloque de
                 * WhatsApp.
                 */
                document.addEventListener('click', function (evento) {
                    var cabecera = evento.target.closest('.fi-section-header');

                    if (!cabecera || !canal) {
                        return;
                    }

                    var seccion = cabecera.closest('.fi-sc-section');
                    var primero = seccion ? seccion.querySelector('[data-ms-clave]') : null;

                    if (!primero) {
                        return;
                    }

                    ultimaClaveAvisada = primero.getAttribute('data-ms-clave');

                    canal.postMessage({ tipo: 'resaltar', clave: ultimaClaveAvisada });
                });

                /* ---------------------------------------------------------
                   VISTA PREVIA → PANEL
                   --------------------------------------------------------- */

                if (!canal) {
                    return;
                }

                canal.onmessage = function (mensaje) {
                    var datos = mensaje.data || {};

                    if (datos.tipo !== 'elegido' || !datos.clave) {
                        return;
                    }

                    irAlCampo(datos.clave);
                };

                /*
                 * Llevar el panel hasta un campo. Tres pasos, y cada uno puede
                 * necesitar esperar al anterior:
                 *
                 *   1. cambiar de pestaña (viaje al servidor: la pestaña activa
                 *      es una propiedad de Livewire);
                 *   2. desplegar el apartado, que nace plegado;
                 *   3. traerlo a la vista, resaltarlo y darle el foco.
                 */
                function irAlCampo(clave) {
                    var destino = mapa[clave];

                    if (!destino) {
                        return;
                    }

                    var componente = window.Livewire ? window.Livewire.find(idComponente) : null;
                    var yaEstamos = document.querySelector('[data-ms-clave="' + clave + '"]');

                    if (yaEstamos || !componente) {
                        revelar(clave, destino);

                        return;
                    }

                    // $set devuelve una promesa que se resuelve cuando el
                    // servidor ya respondió Y el DOM ya se actualizó, así que
                    // después de ella el campo existe. Sin esperar, se buscaría
                    // en el DOM viejo y no se encontraría nunca.
                    componente.set('pagina', destino.pagina).then(function () {
                        revelar(clave, destino);
                    });
                }

                function revelar(clave, destino) {
                    /*
                     * Los apartados nacen plegados. Filament escucha en cada uno
                     * un evento `expand-section` de ventana con su id; se le
                     * manda el que le puso EditarContenido::idDeGrupo().
                     *
                     * Se DESPLIEGA en vez de alternar: alternar cerraría el
                     * apartado si ya estaba abierto, que es justo lo contrario
                     * de lo que se ha pedido al pulsar.
                     */
                    window.dispatchEvent(new CustomEvent('expand-section', {
                        detail: { id: destino.grupo },
                    }));

                    /*
                     * Un fotograma de margen para que Alpine pinte el apartado
                     * abierto: hasta que no lo hace, el campo mide cero de alto
                     * y `scrollIntoView` lo dejaría en un sitio equivocado.
                     */
                    requestAnimationFrame(function () {
                        var contenedor = document.querySelector('[data-ms-clave="' + clave + '"]');

                        if (!contenedor) {
                            return;
                        }

                        contenedor.scrollIntoView({ block: 'center', behavior: 'smooth' });
                        marca(contenedor);

                        // El foco va al control, no al contenedor: es lo que
                        // deja escribir sin tener que volver a pulsar. Los
                        // subidores de archivo no tienen ninguno enfocable y se
                        // quedan solo con el resaltado, que ya es la respuesta.
                        var control = contenedor.querySelector(
                            'input:not([type="hidden"]), textarea, select, [contenteditable="true"]'
                        );

                        if (control) {
                            control.focus({ preventScroll: true });
                        }
                    });
                }

                /*
                 * El resaltado se quita solo a los dos segundos. Es un aviso de
                 * «es aquí», no un estado: si se quedara puesto, después de tres
                 * clics habría tres campos marcados y ninguno significaría nada.
                 */
                var temporizador = null;

                function marca(elemento) {
                    document.querySelectorAll('.ms-campo-elegido').forEach(function (previo) {
                        previo.classList.remove('ms-campo-elegido');
                    });

                    elemento.classList.add('ms-campo-elegido');

                    window.clearTimeout(temporizador);

                    temporizador = window.setTimeout(function () {
                        elemento.classList.remove('ms-campo-elegido');
                    }, 2000);
                }
            })();
        </script>
    @endpush

    <style>
        .ms-editor {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            gap: 1.25rem;
            align-items: start;
        }

        .ms-editor__preview {
            position: sticky;
            top: 5rem;
            display: flex;
            flex-direction: column;
            height: calc(100vh - 8rem);
            border: 1px solid rgb(228 231 235);
            border-radius: .75rem;
            overflow: hidden;
            background: #fff;
        }

        .ms-editor__barra {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            padding: .6rem .9rem;
            border-bottom: 1px solid rgb(228 231 235);
            background: rgb(249 250 251);
        }

        .ms-editor__rotulo {
            font-size: .75rem;
            font-weight: 600;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: rgb(100 116 139);
        }

        /* EL BOTÓN DE RECARGAR.
           Tenía fondo blanco fijo y ningún color de letra propio, así que en el
           panel en modo oscuro heredaba el texto claro del tema y quedaba blanco
           sobre blanco: un rectángulo vacío. Ahora declara sus dos colores, y el
           bloque .dark de abajo los cambia los dos a la vez. Un fondo sin su
           color de letra es media regla. */
        .ms-editor__recargar {
            padding: .3rem .7rem;
            border: 1px solid rgb(203 213 225);
            border-radius: .375rem;
            background: #fff;
            color: rgb(51 65 85);
            font-size: .75rem;
            font-weight: 500;
            cursor: pointer;
        }

        .ms-editor__recargar:hover {
            background: rgb(241 245 249);
            border-color: rgb(148 163 184);
        }

        .ms-editor__preview iframe {
            flex: 1;
            width: 100%;
            border: 0;
        }

        /* EL CAMPO AL QUE ACABA DE LLEVARNOS LA VISTA PREVIA.
           Mismo dorado que usa el puente en el sitio, para que las dos mitades
           se lean como una sola cosa: se pulsa algo amarillo allí y se enciende
           algo amarillo aquí. Se apaga solo a los dos segundos. */
        .ms-campo-elegido {
            border-radius: .5rem;
            outline: 2px solid #DDB304;
            outline-offset: 6px;
            transition: outline-color .6s ease;
        }

        /* En un portátil de 13" partir la pantalla deja el formulario
           inservible: por debajo de 1280px las dos columnas se apilan. */
        @media (max-width: 1280px) {
            .ms-editor {
                grid-template-columns: 1fr;
            }

            .ms-editor__preview {
                position: static;
                height: 70vh;
            }
        }

        .dark .ms-editor__preview,
        .dark .ms-editor__barra {
            border-color: rgb(55 65 81);
            background: rgb(24 24 27);
        }

        .dark .ms-editor__recargar {
            background: rgb(39 39 42);
            border-color: rgb(63 63 70);
            color: rgb(228 228 231);
        }

        .dark .ms-editor__recargar:hover {
            background: rgb(52 52 56);
            border-color: rgb(82 82 91);
        }
    </style>
</x-filament-panels::page>
