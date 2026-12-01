/*
 * La Casa del Pueblo — el guion del sitio (diseño nuevo). Sin librerías.
 *
 * Todo es MEJORA: sin este archivo el sitio se lee entero, los enlaces y las
 * anclas funcionan, el formulario enseña sus tres pasos seguidos y se envía
 * (y vuelve con su aviso), y el carrusel enseña su primera imagen.
 *
 *   §1  El formulario «Queremos escucharte»: los tres pasos, «Siguiente» que
 *       revisa, el resumen, el envío sin recargar (errores junto a cada
 *       campo, de vuelta al paso del error) y, al terminar, WhatsApp.
 *   §2  La barra: «Menú» a pantalla completa (teléfono y tableta).
 *   §3  El carrusel (historias): bordes que regresan y avanzan (con pausa de
 *       9 s) y el centro que abre la imagen en grande.
 *   §4  El visor: una imagen en grande (carrusel, portada y figuras de una
 *       noticia).
 *   §5  El anuncio «Hoy»: pasa solo cada 6 s.
 *   §6  «Contáctanos» (la conversación) y llegar al formulario con la
 *       localidad o el tema ya puestos.
 *   §7  «Arriba» y llegar bien a una #sección desde otra página.
 */
(function () {
  'use strict';

  var reducirMovimiento = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var comportamiento = reducirMovimiento ? 'auto' : 'smooth';
  // Un toque en el carrusel o en «Hoy» los deja quietos este tiempo.
  var PAUSA_MANUAL = 9000;

  // Lleva a una sección de ESTA página. El CSS (scroll-padding-top) ya
  // descuenta la barra fija. Un instante después (no en el mismo clic): al
  // cerrar la conversación el navegador mueve el foco, y eso cancelaba un
  // desplazamiento empezado a la vez. setTimeout y no requestAnimationFrame:
  // éste no llega nunca si la pestaña no se está pintando.
  function irA(id) {
    var destino = document.getElementById(id);
    if (!destino) { return false; }
    setTimeout(function () { destino.scrollIntoView({ behavior: comportamiento, block: 'start' }); }, 30);
    return true;
  }

  /* §1 El formulario ------------------------------------------------------ */
  function pasosDe(form) { return form.querySelectorAll('[data-cp-paso]'); }

  function muestraPaso(form, n) {
    var pasos = pasosDe(form);
    if (!pasos.length || !form.classList.contains('cp-pasos--vivo')) { return; }
    n = Math.max(0, Math.min(pasos.length - 1, n));
    pasos.forEach(function (paso, i) { paso.classList.toggle('es-actual', i === n); });
    form.querySelectorAll('.cp-pasos__progreso li').forEach(function (li, i) { li.classList.toggle('es-hecho', i <= n); });
    var estado = form.querySelector('[data-cp-pasos-estado]');
    if (estado) {
      estado.textContent = (form.getAttribute('data-cp-paso-de') || 'Paso :n de :total')
        .replace(':n', String(n + 1)).replace(':total', String(pasos.length));
    }
    if (n === pasos.length - 1) { pintaResumen(form); }
    form.dataset.paso = String(n);
  }

  function pasoActual(form) { return parseInt(form.dataset.paso || '0', 10); }

  // El paso donde vive un campo (para volver a él con un error).
  function pasoDelCampo(form, campo) {
    var paso = campo && campo.closest('[data-cp-paso]');
    return paso ? Array.prototype.indexOf.call(pasosDe(form), paso) : -1;
  }

  // El resumen del paso 3: lo escrito, con el rótulo de cada campo.
  function pintaResumen(form) {
    var lista = form.querySelector('[data-cp-resumen-lista]');
    if (!lista) { return; }
    lista.innerHTML = '';
    var vistos = {};
    form.querySelectorAll('[data-cp-resumen]').forEach(function (campo) {
      if ((campo.type === 'radio' && !campo.checked) || vistos[campo.name]) { return; }
      vistos[campo.name] = true;
      var valor = (campo.value || '').trim();
      var fila = document.createElement('div');
      var dt = document.createElement('dt');
      var dd = document.createElement('dd');
      dt.textContent = campo.getAttribute('data-cp-resumen');
      dd.textContent = valor !== '' ? (valor.length > 140 ? valor.slice(0, 140) + '…' : valor) : '—';
      fila.appendChild(dt); fila.appendChild(dd); lista.appendChild(fila);
    });
  }

  function hueco(form, nombre) { return form.querySelector('[data-error="' + nombre + '"]'); }

  function marca(form, campo, texto) {
    var h = hueco(form, campo.name);
    if (h) { h.textContent = texto; }
    form.querySelectorAll('[name="' + campo.name + '"]').forEach(function (c) {
      if (texto) { c.setAttribute('aria-invalid', 'true'); } else { c.removeAttribute('aria-invalid'); }
    });
  }

  // ¿Está completo el paso n? Si no, escribe el aviso (el mismo del servidor,
  // data-cp-falta) junto a cada campo y devuelve el primero que falta.
  function faltaEnPaso(form, n) {
    var paso = pasosDe(form)[n];
    if (!paso) { return null; }
    var primero = null;
    var vistos = {};
    paso.querySelectorAll('[required]').forEach(function (campo) {
      if (vistos[campo.name]) { return; }
      vistos[campo.name] = true;
      var lleno = campo.type === 'radio'
        ? !!form.querySelector('input[name="' + campo.name + '"]:checked')
        : (campo.type === 'checkbox' ? campo.checked : campo.value.trim() !== '');
      if (!lleno) {
        marca(form, campo, campo.getAttribute('data-cp-falta') || '');
        if (!primero) { primero = campo; }
      }
    });
    return primero;
  }

  // Si el principio del formulario quedó fuera de la vista (arriba), subir
  // hasta él para que se vea el paso nuevo desde su título.
  function asomaFormulario(form) {
    if (form.getBoundingClientRect().top < 0) { form.scrollIntoView({ behavior: comportamiento, block: 'start' }); }
  }

  function enfoca(campo) {
    if (campo && campo.focus) { campo.focus({ preventScroll: true }); }
    if (campo && campo.scrollIntoView) {
      var caja = campo.getBoundingClientRect();
      if (caja.top < 80 || caja.bottom > window.innerHeight) { campo.scrollIntoView({ behavior: comportamiento, block: 'center' }); }
    }
  }

  document.querySelectorAll('[data-cp-pasos]').forEach(function (form) {
    form.classList.add('cp-pasos--vivo');
    muestraPaso(form, parseInt(form.getAttribute('data-cp-paso-inicial') || '0', 10) || 0);

    form.addEventListener('click', function (evento) {
      var adelante = evento.target.closest('[data-cp-siguiente]');
      var atras = evento.target.closest('[data-cp-atras]');
      if (!adelante && !atras) { return; }
      var actual = pasoActual(form);
      if (adelante) {
        var falta = faltaEnPaso(form, actual);
        if (falta) { enfoca(falta); return; }
      }
      muestraPaso(form, actual + (adelante ? 1 : -1));
      asomaFormulario(form);
      if (adelante) {
        var primero = form.querySelector('.cp-paso.es-actual input:not([type="hidden"]), .cp-paso.es-actual textarea');
        if (primero && primero.type !== 'radio' && primero.type !== 'checkbox') { primero.focus({ preventScroll: true }); }
      }
    });

    // Al corregir un campo, su aviso se va.
    ['input', 'change'].forEach(function (tipo) {
      form.addEventListener(tipo, function (evento) {
        var campo = evento.target;
        if (campo && campo.name && hueco(form, campo.name) && hueco(form, campo.name).textContent !== '') { marca(form, campo, ''); }
      });
    });
  });

  // El envío.
  document.querySelectorAll('[data-formulario-solicitud]').forEach(function (form) {
    var mensaje = form.querySelector('[data-formulario-mensaje]');
    var conPasos = form.hasAttribute('data-cp-pasos');

    function avisa(texto, ok) {
      if (!mensaje) { return; }
      mensaje.textContent = texto;
      mensaje.classList.toggle('cp-formulario__mensaje--ok', !!ok);
    }

    function limpiaErrores() {
      form.querySelectorAll('[data-error]').forEach(function (h) { h.textContent = ''; });
      form.querySelectorAll('[aria-invalid]').forEach(function (c) { c.removeAttribute('aria-invalid'); });
    }

    // Los errores del servidor, junto a cada campo; vuelve al paso del primero.
    function pintaErrores(errores) {
      var primero = null;
      Object.keys(errores || {}).forEach(function (nombre) {
        var texto = (errores[nombre] || [])[0] || '';
        var campo = form.querySelector('[name="' + nombre + '"]');
        if (campo && hueco(form, nombre)) {
          marca(form, campo, texto);
        } else if (hueco(form, nombre)) {
          hueco(form, nombre).textContent = texto;
        } else if (texto) {
          avisa(texto);
        }
        if (!primero) { primero = campo || hueco(form, nombre); }
      });
      if (conPasos && primero) {
        var n = pasoDelCampo(form, primero);
        if (n >= 0) { muestraPaso(form, n); }
      }
      if (primero) { enfoca(primero); }
    }

    form.addEventListener('submit', function (evento) {
      // Antes de nada: ¿todos los pasos completos? Si no, al primero que falte.
      if (conPasos) {
        for (var n = 0; n < pasosDe(form).length; n++) {
          var falta = faltaEnPaso(form, n);
          if (falta) {
            evento.preventDefault();
            muestraPaso(form, n);
            enfoca(falta);
            return;
          }
        }
      }

      if (!window.fetch || !window.FormData) { return; } // envío normal
      evento.preventDefault();

      if (form.getAttribute('aria-busy') === 'true') { return; }
      limpiaErrores();
      avisa('Enviando…');
      form.setAttribute('aria-busy', 'true');

      // La ventana de WhatsApp se abre AHORA, dentro del clic: abierta después
      // de esperar la respuesta, el navegador la bloquearía como ventana
      // emergente. Si el envío falla, se cierra.
      var ventana = null;
      if (form.getAttribute('data-con-whatsapp') === '1') {
        try { ventana = window.open('', '_blank'); } catch (e) { ventana = null; }
      }

      fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
      }).then(function (respuesta) {
        return respuesta.json().catch(function () { return {}; }).then(function (datos) {
          return { estado: respuesta.status, datos: datos };
        });
      }).then(function (r) {
        form.removeAttribute('aria-busy');

        if (r.estado === 200) {
          form.reset();
          if (conPasos) {
            var lista = form.querySelector('[data-cp-resumen-lista]');
            if (lista) { lista.innerHTML = ''; }
            muestraPaso(form, 0);
          }
          avisa(r.datos.mensaje || 'Recibimos tu solicitud.', true);
          if (r.datos.whatsapp && ventana && !ventana.closed) {
            ventana.opener = null;
            ventana.location.href = r.datos.whatsapp;
          } else if (r.datos.whatsapp) {
            window.location.href = r.datos.whatsapp;
          } else if (ventana) {
            ventana.close();
          }
          if (window.grecaptcha && window.grecaptcha.reset) { try { window.grecaptcha.reset(); } catch (e) {} }
          if (window.turnstile && window.turnstile.reset) { try { window.turnstile.reset(); } catch (e) {} }
          return;
        }

        if (ventana) { ventana.close(); }

        if (r.estado === 422) {
          avisa('Revisa los campos marcados.');
          pintaErrores(r.datos.errors);
        } else if (r.estado === 429) {
          avisa('Demasiados envíos seguidos. Espera un minuto e inténtalo de nuevo.');
        } else if (r.estado === 419) {
          avisa('La página llevaba mucho tiempo abierta. Recárgala y vuelve a enviar.');
        } else {
          avisa('No pudimos enviar tu solicitud. Inténtalo de nuevo en un momento.');
        }
      }).catch(function () {
        form.removeAttribute('aria-busy');
        if (ventana) { ventana.close(); }
        avisa('Sin conexión. Revisa tu internet e inténtalo de nuevo.');
      });
    });
  });

  /* §2 La barra: «Menú» --------------------------------------------------- */
  document.querySelectorAll('[data-cp-menu]').forEach(function (menu) {
    var boton = menu.querySelector('[data-cp-menu-boton]');
    var hoja = menu.querySelector('[data-cp-menu-hoja]');
    if (!boton || !hoja) { return; }
    // Sin guion es un enlace al pie (#secciones); con guion, un botón.
    boton.setAttribute('role', 'button');
    boton.setAttribute('aria-expanded', 'false');

    function abre(abrir) {
      boton.setAttribute('aria-expanded', String(abrir));
      hoja.hidden = !abrir;
      var trazo = boton.querySelector('[data-cp-menu-icono] path');
      if (trazo) { trazo.setAttribute('d', abrir ? 'M6 6l12 12M18 6 6 18' : 'M4 7h16M4 12h16M4 17h16'); }
    }
    boton.addEventListener('click', function (evento) {
      evento.preventDefault();
      abre(boton.getAttribute('aria-expanded') !== 'true');
    });
    boton.addEventListener('keydown', function (evento) {
      if (evento.key === ' ') { evento.preventDefault(); boton.click(); }
    });
    // Un enlace del menú: se cierra y el navegador baja a la sección.
    hoja.addEventListener('click', function (evento) { if (evento.target.closest('a')) { abre(false); } });
    document.addEventListener('keydown', function (evento) {
      if (evento.key === 'Escape' && !hoja.hidden) { abre(false); boton.focus(); }
    });
    document.addEventListener('click', function (evento) {
      if (!hoja.hidden && !menu.contains(evento.target)) { abre(false); }
    });
  });

  /* §4 El visor (antes que §3, que lo usa) -------------------------------- */
  var visor = document.querySelector('[data-cp-visor]');
  var alCerrarVisor = null;

  function abreVisor(origen, alCerrar) {
    var dato = function (n) { return origen.getAttribute('data-visor-' + n) || ''; };
    if (!visor || typeof visor.showModal !== 'function') {
      // Navegador sin <dialog>: al menos la imagen, en otra pestaña.
      if (dato('img')) { window.open(dato('img'), '_blank', 'noopener'); }
      if (alCerrar) { alCerrar(); }
      return;
    }
    var img = visor.querySelector('[data-cp-visor-img]');
    var destino = visor.querySelector('[data-cp-visor-destino]');
    img.src = dato('img');
    img.alt = dato('alt');
    visor.querySelector('[data-cp-visor-titulo]').textContent = dato('titulo');
    visor.querySelector('[data-cp-visor-descripcion]').textContent = dato('descripcion');
    destino.hidden = dato('destino') === '';
    destino.setAttribute('href', dato('destino') || '#');
    destino.textContent = dato('rotulo') || 'Ver más';
    if (dato('externo') === '1') {
      destino.setAttribute('target', '_blank');
      destino.setAttribute('rel', 'noopener noreferrer');
    } else {
      destino.removeAttribute('target');
      destino.removeAttribute('rel');
    }
    alCerrarVisor = alCerrar || null;
    visor.showModal();
    // Al cerrar, <dialog> devuelve solo el foco a quien lo abrió.
  }

  if (visor) {
    visor.querySelector('[data-cp-visor-cerrar]').addEventListener('click', function () { visor.close(); });
    // Un clic en el fondo oscuro (fuera de la caja) también cierra.
    visor.addEventListener('click', function (evento) { if (evento.target === visor) { visor.close(); } });
    visor.addEventListener('close', function () {
      visor.querySelector('[data-cp-visor-img]').removeAttribute('src');
      if (alCerrarVisor) { var f = alCerrarVisor; alCerrarVisor = null; f(); }
    });
    // Un destino en ESTA página (#seccion): cerrar y bajar hasta ella.
    visor.querySelector('[data-cp-visor-destino]').addEventListener('click', function (evento) {
      var href = this.getAttribute('href') || '';
      if (href.charAt(0) === '#') {
        evento.preventDefault();
        visor.close();
        irA(href.slice(1));
      }
    });
  }

  // La portada de una noticia (data-cp-abrir-visor) y las figuras de su
  // cuerpo (data-zoom, ImagenBloque) se abren en el visor.
  document.addEventListener('click', function (evento) {
    var boton = evento.target.closest ? evento.target.closest('[data-cp-abrir-visor], [data-zoom]') : null;
    if (!boton) { return; }
    evento.preventDefault();
    if (boton.hasAttribute('data-zoom')) {
      // Las figuras guardan su imagen en data-zoom: se pasa a data-visor-*.
      boton.setAttribute('data-visor-img', boton.getAttribute('data-zoom'));
      boton.setAttribute('data-visor-alt', boton.getAttribute('data-zoom-alt') || '');
    }
    abreVisor(boton, null);
  });

  /* §3 El carrusel (historias) -------------------------------------------- */
  document.querySelectorAll('[data-cp-historias]').forEach(function (historias) {
    var figuras = historias.querySelectorAll('[data-cp-historia]');
    var barras = historias.querySelectorAll('.cp-historias__barras li');
    if (!figuras.length) { return; }
    var actual = 0;
    var espera = null;

    // Las tres zonas solo existen con el guion.
    historias.querySelectorAll('.cp-historias__zona').forEach(function (zona) { zona.hidden = false; });

    function muestra(i) {
      actual = (i + figuras.length) % figuras.length;
      figuras.forEach(function (figura, j) { figura.hidden = j !== actual; });
      barras.forEach(function (barra, j) {
        barra.classList.remove('es-actual', 'es-vista');
        var relleno = barra.firstElementChild;
        // Reinicia la animación de la barra.
        if (relleno) { relleno.style.animation = 'none'; void relleno.offsetWidth; relleno.style.animation = ''; }
        if (j < actual) { barra.classList.add('es-vista'); }
        if (j === actual) { barra.classList.add('es-actual'); }
      });
    }
    function pausaUnMomento() {
      historias.setAttribute('data-pausa-manual', '');
      clearTimeout(espera);
      espera = setTimeout(function () { historias.removeAttribute('data-pausa-manual'); }, PAUSA_MANUAL);
    }

    // Cuando la barra de la actual se llena (7 s, en el CSS), la siguiente.
    barras.forEach(function (barra, j) {
      if (barra.firstElementChild) {
        barra.firstElementChild.addEventListener('animationend', function () {
          if (j === actual && !reducirMovimiento && figuras.length > 1) { muestra(actual + 1); }
        });
      }
    });

    var prev = historias.querySelector('[data-cp-historias-prev]');
    var next = historias.querySelector('[data-cp-historias-next]');
    if (prev) { prev.addEventListener('click', function () { muestra(actual - 1); pausaUnMomento(); }); }
    if (next) { next.addEventListener('click', function () { muestra(actual + 1); pausaUnMomento(); }); }

    // El centro: la imagen en grande. Mientras está abierta, no avanza.
    var abrir = historias.querySelector('[data-cp-historias-abrir]');
    if (abrir) {
      abrir.addEventListener('click', function () {
        historias.setAttribute('data-pausa-visor', '');
        abreVisor(figuras[actual], function () {
          historias.removeAttribute('data-pausa-visor');
          pausaUnMomento();
        });
      });
    }

    // NO se detiene por tener el ratón encima ni el foco (al centrar la página
    // en el carrusel se quedaba quieto): solo un toque en sus zonas y el visor.
    muestra(0);
  });

  /* §5 El anuncio «Hoy» --------------------------------------------------- */
  document.querySelectorAll('[data-cp-hoy]').forEach(function (anuncio) {
    var items = anuncio.querySelectorAll('[data-cp-hoy-item]');
    var puntos = anuncio.querySelectorAll('[data-cp-hoy-ir]');
    if (items.length < 2) { return; }
    var actual = 0;
    var quietoHasta = 0;
    var cada = parseInt(anuncio.getAttribute('data-cp-cada') || '6000', 10);

    function ir(i) {
      actual = (i + items.length) % items.length;
      items.forEach(function (item, j) { item.hidden = j !== actual; });
      puntos.forEach(function (punto, j) { punto.setAttribute('aria-current', String(j === actual)); });
    }
    puntos.forEach(function (punto) {
      punto.addEventListener('click', function () { ir(parseInt(punto.getAttribute('data-cp-hoy-ir'), 10)); });
    });
    // Como el carrusel: el ratón encima no lo detiene; un toque, un momento.
    ['pointerdown', 'keydown'].forEach(function (t) {
      anuncio.addEventListener(t, function () { quietoHasta = Date.now() + PAUSA_MANUAL; }, { passive: true });
    });
    if (!reducirMovimiento) {
      setInterval(function () {
        // Solo si se ve (en la portada de la computadora está escondido).
        if (Date.now() > quietoHasta && !document.hidden && anuncio.offsetParent !== null) { ir(actual + 1); }
      }, cada);
    }
  });

  /* §6 «Contáctanos» y llegar al formulario ------------------------------- */
  var charla = document.getElementById('cp-charla');
  var hayPopover = !!(charla && typeof charla.showPopover === 'function');
  // Sin «popover» (navegadores viejos) la conversación sigue escondida y
  // «Contáctanos» baja a #contacto, como en el teléfono.
  if (hayPopover) { charla.removeAttribute('hidden'); }

  function cierraCharla() {
    if (hayPopover) { try { charla.hidePopover(); } catch (e) {} }
  }

  document.querySelectorAll('[data-cp-contactanos]').forEach(function (boton) {
    boton.addEventListener('click', function (evento) {
      // En el teléfono (< 700 px) sigue de largo hasta #contacto.
      if (!hayPopover || window.innerWidth < 700) { return; }
      evento.preventDefault();
      charla.showPopover();
      var primera = charla.querySelector('.cp-charla__respuestas a');
      if (primera) { primera.focus({ preventScroll: true }); }
    });
  });

  if (charla) {
    // Las respuestas que son anclas (#escuchanos, #contacto): cerrar y bajar.
    // La de WhatsApp se abre en otra pestaña y la conversación se cierra.
    charla.addEventListener('click', function (evento) {
      var enlace = evento.target.closest('a[href]');
      if (!enlace || enlace.hasAttribute('data-cp-al-formulario')) { return; }
      var href = enlace.getAttribute('href') || '';
      if (href.charAt(0) === '#') {
        evento.preventDefault();
        cierraCharla();
        irA(href.slice(1));
      } else {
        setTimeout(cierraCharla, 0);
      }
    });
  }

  // Una localidad (Gestión comunitaria) o una respuesta de la conversación:
  // al formulario con la localidad escrita o el tema elegido. Sin guion, el
  // enlace solo baja a #escuchanos.
  document.addEventListener('click', function (evento) {
    var origen = evento.target.closest('[data-cp-al-formulario]');
    var form = document.querySelector('[data-cp-pasos]');
    if (!origen || !form) { return; }
    evento.preventDefault();
    cierraCharla();

    var localidad = origen.getAttribute('data-localidad');
    var tema = origen.getAttribute('data-tema');
    if (localidad) {
      var campo = form.querySelector('[data-cp-localidad]');
      if (campo) { campo.value = localidad; marca(form, campo, ''); }
    }
    if (tema) {
      form.querySelectorAll('input[name="tema"]').forEach(function (radio) { radio.checked = radio.value === tema; });
    }
    // Con tema: al paso 2 si los datos del paso 1 ya están; si no, al 1 (con
    // el tema ya elegido). Con localidad: al paso 1.
    var paso1Completo = Array.prototype.every.call(pasosDe(form)[0].querySelectorAll('[required]'), function (c) { return c.value.trim() !== ''; });
    muestraPaso(form, tema && paso1Completo ? 1 : 0);
    irA('escuchanos');
  });

  /* §7 «Arriba» y la llegada a una #sección ------------------------------- */
  document.querySelectorAll('[data-cp-arriba]').forEach(function (enlace) {
    enlace.addEventListener('click', function (evento) {
      evento.preventDefault();
      window.scrollTo({ top: 0, behavior: comportamiento });
    });
  });

  // Al llegar con #ancla desde otra página (p. ej. «Comparte tu solicitud»
  // desde una noticia → /#escuchanos), el navegador salta antes de que las
  // letras y las imágenes terminen de cargar, y la sección se mueve. Al
  // terminar de cargar, se vuelve a acomodar si nadie ha tocado la página.
  if (window.location.hash.length > 1) {
    var tocada = false;
    ['wheel', 'touchstart', 'keydown', 'pointerdown'].forEach(function (t) {
      window.addEventListener(t, function () { tocada = true; }, { passive: true, once: true });
    });
    window.addEventListener('load', function () {
      var id;
      try { id = decodeURIComponent(window.location.hash.slice(1)); } catch (e) { return; }
      var destino = document.getElementById(id);
      // 'instant': con 'auto' mandaría el scroll-behavior:smooth del CSS.
      if (destino && !tocada) {
        try { destino.scrollIntoView({ behavior: 'instant', block: 'start' }); } catch (e) { destino.scrollIntoView(true); }
      }
    });
  }
})();
