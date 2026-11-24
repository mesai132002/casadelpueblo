/*
 * La Casa del Pueblo — el guion del sitio. Sin librerías.
 *
 * Todo es MEJORA: sin este archivo el sitio se lee entero, el formulario se
 * envía (y vuelve con su aviso) y el carrusel se desliza con el dedo.
 *
 *   §1  El formulario «Queremos escucharte»: envío sin recargar, errores junto
 *       a cada campo y, al terminar, WhatsApp con el mensaje armado.
 *   §2  El carrusel: flechas, puntos y paso automático.
 *   §3  El visor: la imagen abierta en grande (carrusel y figuras).
 */
(function () {
  'use strict';

  var reducirMovimiento = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* §1 El formulario ----------------------------------------------------- */
  document.querySelectorAll('[data-formulario-solicitud]').forEach(function (form) {
    var mensaje = form.querySelector('[data-formulario-mensaje]');

    function limpiaErrores() {
      form.querySelectorAll('[data-error]').forEach(function (hueco) { hueco.textContent = ''; });
    }

    function pintaErrores(errores) {
      var primero = null;
      Object.keys(errores || {}).forEach(function (campo) {
        var hueco = form.querySelector('[data-error="' + campo + '"]');
        var texto = (errores[campo] || [])[0] || '';
        if (hueco) {
          hueco.textContent = texto;
        } else if (mensaje && texto) {
          mensaje.textContent = texto;
        }
        if (!primero) { primero = form.querySelector('[name="' + campo + '"]'); }
      });
      if (primero && primero.focus) { primero.focus(); }
    }

    form.addEventListener('submit', function (evento) {
      if (!window.fetch || !window.FormData) { return; } // envío normal
      evento.preventDefault();

      if (form.getAttribute('aria-busy') === 'true') { return; }
      limpiaErrores();
      if (mensaje) { mensaje.textContent = 'Enviando…'; mensaje.classList.remove('msg--ok'); }
      form.setAttribute('aria-busy', 'true');

      // La ventana de WhatsApp se abre AHORA, dentro del clic: abierta después
      // de esperar la respuesta, el navegador la bloquearía como ventana
      // emergente. Si el envío falla, se cierra.
      var ventana = null;
      if (form.getAttribute('data-con-whatsapp') === '1' && form.checkValidity()) {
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
          if (mensaje) { mensaje.textContent = r.datos.mensaje || 'Recibimos tu solicitud.'; mensaje.classList.add('msg--ok'); }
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
          if (mensaje) { mensaje.textContent = 'Revisa los campos marcados.'; }
          pintaErrores(r.datos.errors);
        } else if (r.estado === 429) {
          if (mensaje) { mensaje.textContent = 'Demasiados envíos seguidos. Espera un minuto e inténtalo de nuevo.'; }
        } else if (r.estado === 419) {
          if (mensaje) { mensaje.textContent = 'La página llevaba mucho tiempo abierta. Recárgala y vuelve a enviar.'; }
        } else if (mensaje) {
          mensaje.textContent = 'No pudimos enviar tu solicitud. Inténtalo de nuevo en un momento.';
        }
      }).catch(function () {
        form.removeAttribute('aria-busy');
        if (ventana) { ventana.close(); }
        if (mensaje) { mensaje.textContent = 'Sin conexión. Revisa tu internet e inténtalo de nuevo.'; }
      });
    });
  });

  /* §2 El carrusel -------------------------------------------------------- */
  document.querySelectorAll('[data-carrusel]').forEach(function (carrusel) {
    var pista = carrusel.querySelector('[data-carrusel-pista]');
    var items = carrusel.querySelectorAll('[data-carrusel-item]');
    var prev = carrusel.querySelector('[data-carrusel-prev]');
    var next = carrusel.querySelector('[data-carrusel-next]');
    var puntos = carrusel.querySelector('[data-carrusel-puntos]');
    var botonesPunto = carrusel.querySelectorAll('[data-carrusel-ir]');
    if (!pista || items.length < 2) { return; }

    [prev, next, puntos].forEach(function (el) { if (el) { el.hidden = false; } });

    function actual() {
      return Math.round(pista.scrollLeft / Math.max(1, pista.clientWidth));
    }
    function ir(i) {
      var total = items.length;
      i = (i + total) % total;
      pista.scrollTo({ left: i * pista.clientWidth, behavior: reducirMovimiento ? 'auto' : 'smooth' });
    }
    function marca() {
      var i = actual();
      botonesPunto.forEach(function (b, n) { b.setAttribute('aria-current', n === i ? 'true' : 'false'); });
    }

    if (prev) { prev.addEventListener('click', function () { ir(actual() - 1); }); }
    if (next) { next.addEventListener('click', function () { ir(actual() + 1); }); }
    botonesPunto.forEach(function (b) {
      b.addEventListener('click', function () { ir(parseInt(b.getAttribute('data-carrusel-ir'), 10) || 0); });
    });
    pista.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') { e.preventDefault(); ir(actual() + 1); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); ir(actual() - 1); }
    });

    var espera;
    pista.addEventListener('scroll', function () {
      clearTimeout(espera);
      espera = setTimeout(marca, 80);
    }, { passive: true });
    marca();

    // Paso automático cada 7 s. Se detiene con el ratón encima, con el foco
    // dentro, con la pestaña oculta y si el sistema pide reducir movimiento.
    if (!reducirMovimiento) {
      var quieto = false;
      ['mouseenter', 'focusin', 'touchstart'].forEach(function (ev) {
        carrusel.addEventListener(ev, function () { quieto = true; }, { passive: true });
      });
      ['mouseleave', 'focusout'].forEach(function (ev) {
        carrusel.addEventListener(ev, function () { quieto = false; });
      });
      setInterval(function () {
        if (!quieto && !document.hidden && !(visor && visor.open)) { ir(actual() + 1); }
      }, 7000);
    }
  });

  /* §3 El visor ----------------------------------------------------------- */
  var visor = document.getElementById('visor');

  function abreVisor(datos, origen) {
    if (!visor || typeof visor.showModal !== 'function') {
      // Navegador sin <dialog>: al menos la imagen, en otra pestaña.
      if (datos.img) { window.open(datos.img, '_blank', 'noopener'); }
      return;
    }
    var img = visor.querySelector('[data-visor-img]');
    var titulo = visor.querySelector('[data-visor-titulo]');
    var descripcion = visor.querySelector('[data-visor-descripcion]');
    var destino = visor.querySelector('[data-visor-destino]');

    img.src = datos.img || '';
    img.alt = datos.alt || '';
    titulo.textContent = datos.titulo || '';
    titulo.hidden = !datos.titulo;
    descripcion.textContent = datos.descripcion || '';

    if (datos.destino) {
      destino.href = datos.destino;
      destino.textContent = datos.rotulo || 'Ver más';
      if (datos.externo) {
        destino.target = '_blank';
        destino.rel = 'noopener noreferrer';
      } else {
        destino.removeAttribute('target');
        destino.removeAttribute('rel');
      }
      destino.hidden = false;
    } else {
      destino.hidden = true;
    }

    visor._origen = origen || null;
    visor.showModal();
  }

  if (visor) {
    visor.querySelector('[data-visor-cerrar]').addEventListener('click', function () { visor.close(); });
    // Tocar fuera de la ventana (en el fondo oscuro) la cierra.
    visor.addEventListener('click', function (e) { if (e.target === visor) { visor.close(); } });
    // Un destino en ESTA página (#seccion): cerrar y bajar hasta ella.
    visor.querySelector('[data-visor-destino]').addEventListener('click', function () {
      var href = this.getAttribute('href') || '';
      if (href.charAt(0) === '#') { visor.close(); }
    });
    visor.addEventListener('close', function () {
      var img = visor.querySelector('[data-visor-img]');
      if (img) { img.removeAttribute('src'); }
      if (visor._origen && visor._origen.focus) { visor._origen.focus(); }
    });
  }

  document.addEventListener('click', function (e) {
    var boton = e.target.closest ? e.target.closest('[data-abrir-img], [data-zoom]') : null;
    if (!boton) { return; }
    e.preventDefault();

    if (boton.hasAttribute('data-zoom')) {
      abreVisor({ img: boton.getAttribute('data-zoom'), alt: boton.getAttribute('data-zoom-alt') || '' }, boton);
      return;
    }

    abreVisor({
      img: boton.getAttribute('data-abrir-img'),
      alt: boton.getAttribute('data-abrir-alt'),
      titulo: boton.getAttribute('data-abrir-titulo'),
      descripcion: boton.getAttribute('data-abrir-descripcion'),
      destino: boton.getAttribute('data-abrir-destino'),
      rotulo: boton.getAttribute('data-abrir-rotulo'),
      externo: boton.getAttribute('data-abrir-externo') === '1'
    }, boton);
  });
})();
