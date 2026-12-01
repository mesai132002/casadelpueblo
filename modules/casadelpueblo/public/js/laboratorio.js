/*
 * La Casa del Pueblo — EL GUION DEL LABORATORIO DE DISEÑO (/experimentar-diseno).
 * Solo lo carga laboratorio.blade.php. Sin librerías.
 *
 *   §1  La barra del laboratorio: vista, letras, tema y marcas (se recuerdan)
 *   §2  Nada sale del laboratorio: enlaces, anclas dentro del marco y avisos
 *   §3  Ir al formulario con la localidad o el tema ya puestos
 *   §4  Barra B: el menú a pantalla completa
 *   §5  Carrusel A (tira) y B (historias: bordes, pausa de 9 s y visor),
 *       el visor (la imagen en grande) y el anuncio «Hoy» de Noticias
 *   §6  Comunidades B: la pausa de la cinta
 *   §7  Formularios: los tres pasos de A, el resumen, y NUNCA enviar
 *   §8  Lo que aparece al verse (la conversación de la portada B)
 *   §9  Las páginas de muestra: abrir una imagen en el visor y llegar a #ancla
 */
(function () {
  'use strict';

  var cuerpo = document.body;
  var reducirMovimiento = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* §1 La barra del laboratorio ------------------------------------------ */
  // La MUESTRA (laboratorio-muestra.blade.php) solo deja cambiar el tema y las
  // marcas, y lo guarda aparte: su vista y sus letras son las elegidas.
  var esMuestra = cuerpo.hasAttribute('data-lab-muestra');
  var CLAVE = esMuestra ? 'laboratorio-casadelpueblo-muestra' : 'laboratorio-casadelpueblo';
  var ajustes = esMuestra
    ? { vista: 'escritorio', letras: 'plaza', tema: 'claro', marcas: 'no' }
    : { vista: 'telefono', letras: 'plaza', tema: 'claro', marcas: 'si' };
  try {
    var guardados = JSON.parse(localStorage.getItem(CLAVE) || '{}');
    if (esMuestra) { guardados = { tema: guardados.tema, marcas: guardados.marcas }; }
    Object.keys(guardados).forEach(function (k) { if (guardados[k]) { ajustes[k] = guardados[k]; } });
  } catch (e) {}

  function aplica() {
    cuerpo.dataset.vista = ajustes.vista;
    cuerpo.dataset.letras = ajustes.letras;
    cuerpo.dataset.tema = ajustes.tema;
    cuerpo.dataset.marcas = ajustes.marcas;
    ['vista', 'letras', 'tema'].forEach(function (grupo) {
      document.querySelectorAll('[data-lab-' + grupo + ']').forEach(function (boton) {
        boton.setAttribute('aria-pressed', String(boton.getAttribute('data-lab-' + grupo) === ajustes[grupo]));
      });
    });
    var marcas = document.querySelector('[data-lab-marcas]');
    if (marcas) { marcas.setAttribute('aria-pressed', String(ajustes.marcas === 'si')); }
    try { localStorage.setItem(CLAVE, JSON.stringify(ajustes)); } catch (e) {}
  }

  document.querySelectorAll('[data-lab-vista],[data-lab-letras],[data-lab-tema]').forEach(function (boton) {
    boton.addEventListener('click', function () {
      ['vista', 'letras', 'tema'].forEach(function (grupo) {
        var valor = boton.getAttribute('data-lab-' + grupo);
        if (valor) { ajustes[grupo] = valor; }
      });
      aplica();
    });
  });
  var botonMarcas = document.querySelector('[data-lab-marcas]');
  if (botonMarcas) {
    botonMarcas.addEventListener('click', function () {
      ajustes.marcas = ajustes.marcas === 'si' ? 'no' : 'si';
      aplica();
    });
  }
  aplica();

  // La altura real de la barra (fija) para que las barras de las propuestas
  // se queden debajo de ella al deslizar.
  var herramientas = document.querySelector('.lab-herramientas');
  function mideBarra() {
    if (herramientas) { cuerpo.style.setProperty('--lab-tapa', herramientas.offsetHeight + 'px'); }
  }
  mideBarra();
  window.addEventListener('resize', mideBarra);

  /* §2 Nada sale del laboratorio ----------------------------------------- */
  var toast = document.querySelector('[data-lab-toast]');
  var temporizador = null;
  function avisa(texto) {
    if (!toast) { return; }
    toast.textContent = texto;
    toast.hidden = false;
    clearTimeout(temporizador);
    temporizador = setTimeout(function () { toast.hidden = true; }, 3600);
  }

  function marcoDe(el) { return el.closest('[data-lab-marco]'); }

  // Si lo tocado vive en la ventana de chat (popover), se cierra al elegir.
  function cierraChat(el) {
    var abierto = el.closest('[popover]');
    if (abierto && abierto.hidePopover) { try { abierto.hidePopover(); } catch (e) {} }
  }

  // Lleva a una sección DENTRO del mismo marco (data-cp-ancla="…"), con su
  // titular a la vista: descuenta la barra del laboratorio (--lab-tapa) y la
  // barra fija de la propuesta, si el marco tiene una.
  function irA(marco, ancla) {
    if (!marco) { return false; }
    var tapa = parseFloat(getComputedStyle(cuerpo).getPropertyValue('--lab-tapa')) || 0;
    var hasta;

    if (ancla === 'inicio' || ancla === 'arriba') {
      // «Arriba» y la marca: al PRINCIPIO del marco (en la muestra, de la
      // página). No se mide la barra: es fija y siempre está «arriba», por
      // eso con ella el salto se quedaba corto.
      hasta = function () {
        return marco.classList.contains('lab-marco--muestra') ? 0 : marco.getBoundingClientRect().top + window.scrollY - tapa;
      };
    } else {
      var destino = marco.querySelector('[data-cp-ancla="' + ancla + '"]');
      if (!destino) { return false; }
      var barra = marco.querySelector('.cp-barra');
      var arriba = tapa + (barra ? barra.offsetHeight : 0) + 8;
      hasta = function () { return destino.getBoundingClientRect().top + window.scrollY - arriba; };
    }

    // Un cuadro después: al cerrar la ventana de chat el navegador mueve el
    // foco, y eso cancelaba un desplazamiento empezado en el mismo instante.
    requestAnimationFrame(function () {
      window.scrollTo({ top: Math.max(0, hasta()), behavior: reducirMovimiento ? 'auto' : 'smooth' });
    });
    return true;
  }

  // ¿Es un enlace a otra página DE MUESTRA? (esos sí navegan)
  // «!== -1» y no «=== 0»: en una subcarpeta (p. ej. /carpeta/casadelpueblo)
  // la ruta empieza con la subcarpeta, no con /experimentar-diseno.
  function esDeLaMuestra(enlace) {
    return enlace.origin === window.location.origin
      && enlace.pathname.indexOf('/experimentar-diseno/muestra') !== -1
      && !(enlace.pathname === window.location.pathname && enlace.search === window.location.search && enlace.hash !== '');
  }

  document.addEventListener('click', function (evento) {
    var marco = marcoDe(evento.target);
    if (!marco) { return; }

    var aviso = evento.target.closest('[data-lab-aviso]');
    if (aviso) { avisa(aviso.getAttribute('data-lab-aviso')); return; }

    var enlace = evento.target.closest('a[href]');
    if (!enlace) { return; }
    // Entre páginas de muestra (portada ↔ noticias ↔ ficha) se navega de
    // verdad; si lleva #ancla, la página de llegada salta a ella (§9).
    if (esDeLaMuestra(enlace)) { cierraChat(enlace); return; }
    evento.preventDefault();

    // «Contáctanos» de la portada elegida: en pantallas anchas abre el chat;
    // en el teléfono sigue de largo hasta #contacto (abajo).
    var charlaId = enlace.getAttribute('data-cp-contactanos');
    var charla = charlaId ? document.getElementById(charlaId) : null;
    if (charla && charla.showPopover && marco.clientWidth >= 700) {
      charla.showPopover();
      var primera = charla.querySelector('.cp-charla__respuestas button, .cp-charla__respuestas a');
      if (primera) { primera.focus({ preventScroll: true }); }
      return;
    }
    cierraChat(enlace);

    var href = enlace.getAttribute('href') || '';
    if (enlace.getAttribute('aria-disabled') === 'true') {
      avisa('Este dato está «Por confirmar» en Datos de la Casa: el botón se activa al llenarlo.');
    } else if (href.charAt(0) === '#') {
      var ancla = href.slice(1) || 'inicio';
      cierraMenus(marco);
      if (!irA(marco, ancla)) {
        // Un ancla que no está en ESTA página de muestra (el menú desde una
        // noticia): a la portada de muestra, en esa sección.
        var inicio = marco.getAttribute('data-lab-inicio');
        if (inicio) { window.location.href = inicio + '#' + ancla; }
        else { avisa('En la página, esto lleva a la sección «' + ancla + '».'); }
      }
    } else if (href.indexOf('wa.me') !== -1 || href.indexOf('whatsapp') !== -1) {
      avisa('En la página, esto abre WhatsApp con el número de Datos de la Casa.');
    } else if (href.indexOf('google.com/maps') !== -1) {
      avisa('En la página, esto abre el mapa con la dirección.');
    } else {
      avisa('En el laboratorio los enlaces no salen. En la página lleva a: ' + href.replace(/^https?:\/\/[^/]+/, '') );
    }
  });

  /* §3 Al formulario con la localidad o el tema -------------------------- */
  document.addEventListener('click', function (evento) {
    var boton = evento.target.closest('[data-lab-al-formulario]');
    if (!boton) { return; }
    var marco = marcoDe(boton);
    cierraChat(boton);
    var localidad = boton.getAttribute('data-localidad');
    var tema = boton.getAttribute('data-tema');
    var form = marco && marco.querySelector('[data-cp-form]');

    if (!form) {
      avisa(localidad
        ? 'En la página, esto abre el formulario con «' + localidad + '» ya escrita.'
        : 'En la página, esto abre el formulario con el tema «' + tema + '» ya elegido.');
      return;
    }
    if (localidad) {
      var campo = form.querySelector('[data-cp-localidad]');
      if (campo) { campo.value = localidad; }
    }
    if (tema) {
      form.querySelectorAll('input[name="tema"]').forEach(function (radio) { radio.checked = radio.value === tema; });
    }
    // En el de pasos: al paso del tema si se eligió tema; si no, al primero.
    if (form.hasAttribute('data-cp-pasos')) { muestraPaso(form, tema ? 1 : 0); }
    irA(marco, 'escuchanos');
    avisa(localidad ? 'Listo: «' + localidad + '» ya está escrita en el formulario.' : 'Listo: el tema «' + tema + '» ya está elegido.');
  });

  /* §4 Barra B: el menú --------------------------------------------------- */
  function cierraMenus(marco) {
    marco.querySelectorAll('[data-cp-menu]').forEach(function (menu) { abreMenu(menu, false); });
  }
  function abreMenu(menu, abrir) {
    var boton = menu.querySelector('[data-cp-menu-boton]');
    var hoja = menu.querySelector('[data-cp-menu-hoja]');
    if (!boton || !hoja) { return; }
    boton.setAttribute('aria-expanded', String(abrir));
    hoja.hidden = !abrir;
    var icono = boton.querySelector('[data-cp-menu-icono] path');
    if (icono) { icono.setAttribute('d', abrir ? 'M6 6l12 12M18 6 6 18' : 'M4 7h16M4 12h16M4 17h16'); }
  }
  document.querySelectorAll('[data-cp-menu]').forEach(function (menu) {
    var boton = menu.querySelector('[data-cp-menu-boton]');
    if (!boton) { return; }
    boton.addEventListener('click', function () {
      abreMenu(menu, boton.getAttribute('aria-expanded') !== 'true');
    });
    menu.addEventListener('keydown', function (evento) {
      if (evento.key === 'Escape') { abreMenu(menu, false); boton.focus(); }
    });
  });

  /* §5 Carruseles ---------------------------------------------------------- */
  // A · Tira: contador y flechas.
  document.querySelectorAll('[data-cp-tira]').forEach(function (tira) {
    var pista = tira.querySelector('[data-cp-tira-pista]');
    var items = pista ? pista.children : [];
    var actual = tira.querySelector('[data-cp-tira-actual]');
    var prev = tira.querySelector('[data-cp-tira-prev]');
    var next = tira.querySelector('[data-cp-tira-next]');
    if (!pista || !items.length) { return; }

    function indice() {
      var mejor = 0;
      var menor = Infinity;
      var izquierda = pista.getBoundingClientRect().left + parseFloat(getComputedStyle(pista).scrollPaddingLeft || 0);
      Array.prototype.forEach.call(items, function (item, i) {
        var d = Math.abs(item.getBoundingClientRect().left - izquierda);
        if (d < menor) { menor = d; mejor = i; }
      });
      return mejor;
    }
    function pinta() {
      var i = indice();
      if (actual) { actual.textContent = String(i + 1); }
      if (prev) { prev.disabled = i === 0; }
      if (next) { next.disabled = i === items.length - 1; }
    }
    function ir(i) {
      var item = items[Math.max(0, Math.min(items.length - 1, i))];
      pista.scrollTo({ left: item.offsetLeft - pista.firstElementChild.offsetLeft, behavior: reducirMovimiento ? 'auto' : 'smooth' });
    }
    if (prev) { prev.addEventListener('click', function () { ir(indice() - 1); }); }
    if (next) { next.addEventListener('click', function () { ir(indice() + 1); }); }
    var espera = null;
    pista.addEventListener('scroll', function () { clearTimeout(espera); espera = setTimeout(pinta, 60); }, { passive: true });
    pinta();
  });

  // B · Historias (la elegida): barras que se llenan en 7 s; el borde
  // izquierdo regresa y el derecho avanza, y entonces el paso solo se detiene
  // PAUSA_MANUAL ms para verla con calma; el centro (y «Toca…») abre el visor.
  var PAUSA_MANUAL = 9000;

  document.querySelectorAll('[data-cp-historias]').forEach(function (historias) {
    var figuras = historias.querySelectorAll('[data-cp-historia]');
    var barras = historias.querySelectorAll('.cp-historias__barras li');
    if (!figuras.length) { return; }
    var actual = 0;
    var espera = null;

    function muestra(i) {
      actual = (i + figuras.length) % figuras.length;
      figuras.forEach(function (figura, j) { figura.hidden = j !== actual; });
      barras.forEach(function (barra, j) {
        barra.classList.remove('es-actual', 'es-vista');
        var relleno = barra.firstElementChild;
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

    historias.querySelectorAll('[data-cp-historias-abrir]').forEach(function (boton) {
      boton.addEventListener('click', function () {
        historias.setAttribute('data-pausa-visor', '');
        abreVisor(figuras[actual], marcoDe(historias), boton, function () {
          historias.removeAttribute('data-pausa-visor');
          pausaUnMomento();
        });
      });
    });

    // NO se detiene por tener el ratón encima ni el foco: al centrar la
    // página en el carrusel se quedaba quieto (report, «Details…» 2). Solo
    // la detienen un toque en sus zonas (9 s) y el visor abierto.
    muestra(0);
  });

  /* El visor: la imagen en grande con su título, descripción y botón. */
  var visor = document.querySelector('[data-cp-visor]');
  var alCerrarVisor = null;
  var marcoDelVisor = null;

  function abreVisor(figura, marco, origen, alCerrar) {
    if (!visor || !figura || !visor.showModal) { avisa('En la página se abre en grande con su descripción y su botón.'); return; }
    var dato = function (n) { return figura.getAttribute('data-visor-' + n) || ''; };
    var img = visor.querySelector('[data-cp-visor-img]');
    var destino = visor.querySelector('[data-cp-visor-destino]');
    img.src = dato('img');
    img.alt = dato('alt');
    visor.querySelector('[data-cp-visor-titulo]').textContent = dato('titulo');
    visor.querySelector('[data-cp-visor-descripcion]').textContent = dato('descripcion');
    destino.hidden = dato('destino') === '';
    destino.setAttribute('href', dato('destino') || '#');
    destino.textContent = dato('rotulo');
    marcoDelVisor = marco;
    alCerrarVisor = alCerrar;
    visor.showModal();
    // El foco vuelve solo a quien lo abrió al cerrar (lo hace <dialog>).

  }

  if (visor) {
    visor.querySelector('[data-cp-visor-cerrar]').addEventListener('click', function () { visor.close(); });
    // Un clic en el fondo oscuro (fuera de la caja) también cierra.
    visor.addEventListener('click', function (evento) { if (evento.target === visor) { visor.close(); } });
    visor.addEventListener('close', function () {
      if (alCerrarVisor) { alCerrarVisor(); alCerrarVisor = null; }
    });
    visor.querySelector('[data-cp-visor-destino]').addEventListener('click', function (evento) {
      evento.preventDefault();
      var href = this.getAttribute('href') || '';
      visor.close();
      if (href.charAt(0) === '#' && marcoDelVisor && irA(marcoDelVisor, href.slice(1))) { return; }
      avisa('En la página, este botón lleva a: ' + href.replace(/^https?:\/\/[^/]+/, ''));
    });
  }

  /* La noticia de «Hoy» (Noticias con anuncio, en el teléfono): pasa sola. */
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
      setInterval(function () { if (Date.now() > quietoHasta && !document.hidden) { ir(actual + 1); } }, cada);
    }
  });

  /* §6 Comunidades B: pausa de la cinta ---------------------------------- */
  document.querySelectorAll('[data-cp-cinta-pausa]').forEach(function (boton) {
    var seccion = boton.closest('.cp-comunidades');
    var cinta = seccion && seccion.querySelector('[data-cp-cinta]');
    if (!cinta) { return; }
    boton.addEventListener('click', function () {
      var pausada = cinta.hasAttribute('data-pausa');
      if (pausada) { cinta.removeAttribute('data-pausa'); } else { cinta.setAttribute('data-pausa', ''); }
      boton.setAttribute('aria-pressed', String(!pausada));
      boton.setAttribute('aria-label', pausada ? 'Detener la cinta' : 'Mover la cinta');
    });
  });

  /* §7 Formularios ---------------------------------------------------------- */
  function muestraPaso(form, n) {
    var pasos = form.querySelectorAll('[data-cp-paso]');
    n = Math.max(0, Math.min(pasos.length - 1, n));
    pasos.forEach(function (paso, i) { paso.classList.toggle('es-actual', i === n); });
    form.querySelectorAll('.cp-pasos__progreso li').forEach(function (li, i) { li.classList.toggle('es-hecho', i <= n); });
    var estado = form.querySelector('[data-cp-pasos-estado]');
    if (estado) { estado.textContent = 'Paso ' + (n + 1) + ' de ' + pasos.length; }
    if (n === pasos.length - 1) { pintaResumen(form); }
    form.dataset.paso = String(n);
  }
  function pintaResumen(form) {
    var lista = form.querySelector('[data-cp-resumen-lista]');
    if (!lista) { return; }
    lista.innerHTML = '';
    var vistos = {};
    form.querySelectorAll('[data-cp-resumen]').forEach(function (campo) {
      if ((campo.type === 'radio' && !campo.checked) || vistos[campo.name]) { return; }
      var valor = (campo.value || '').trim();
      if (campo.type === 'radio') { vistos[campo.name] = true; }
      var fila = document.createElement('div');
      var dt = document.createElement('dt');
      var dd = document.createElement('dd');
      dt.textContent = campo.getAttribute('data-cp-resumen');
      dd.textContent = valor !== '' ? (valor.length > 140 ? valor.slice(0, 140) + '…' : valor) : '—';
      fila.appendChild(dt); fila.appendChild(dd); lista.appendChild(fila);
    });
  }

  document.querySelectorAll('[data-cp-pasos]').forEach(function (form) {
    form.classList.add('cp-pasos--vivo');
    muestraPaso(form, 0);
    form.addEventListener('click', function (evento) {
      var actual = parseInt(form.dataset.paso || '0', 10);
      var adelante = evento.target.closest('[data-cp-siguiente]');
      var atras = evento.target.closest('[data-cp-atras]');
      if (!adelante && !atras) { return; }
      muestraPaso(form, actual + (adelante ? 1 : -1));
      var visible = form.querySelector('.cp-paso.es-actual input, .cp-paso.es-actual textarea');
      if (visible && adelante) { visible.focus({ preventScroll: true }); }
      form.scrollIntoView({ behavior: reducirMovimiento ? 'auto' : 'smooth', block: 'nearest' });
    });
  });

  // NINGÚN formulario del laboratorio se envía.
  document.querySelectorAll('[data-cp-form]').forEach(function (form) {
    form.addEventListener('submit', function (evento) {
      evento.preventDefault();
      var mensaje = form.querySelector('[data-cp-mensaje]');
      var texto = 'En el laboratorio no se envía nada. En la página, aquí se guarda la solicitud y se abre WhatsApp, como hoy.';
      if (mensaje) { mensaje.textContent = texto; }
      avisa(texto);
    });
  });

  /* §9 Las páginas de muestra ---------------------------------------------- */
  // Cualquier imagen con data-cp-abrir-visor (la portada de una noticia) se
  // abre en el visor, como las del carrusel.
  document.querySelectorAll('[data-cp-abrir-visor]').forEach(function (boton) {
    boton.addEventListener('click', function () { abreVisor(boton, marcoDe(boton), boton, null); });
  });
  // Al llegar con #ancla desde otra página de muestra (p. ej. «Comparte tu
  // solicitud» desde una noticia → la portada #escuchanos), saltar a ella.
  if (window.location.hash.length > 1) {
    var marcoDeLlegada = document.querySelector('.lab-marco--muestra[data-lab-marco]');
    if (marcoDeLlegada) {
      window.addEventListener('load', function () { irA(marcoDeLlegada, decodeURIComponent(window.location.hash.slice(1))); });
    }
  }

  /* §8 Lo que aparece al verse --------------------------------------------- */
  var aparece = document.querySelectorAll('[data-cp-aparece]');
  if ('IntersectionObserver' in window && !reducirMovimiento) {
    var observador = new IntersectionObserver(function (entradas) {
      entradas.forEach(function (entrada) {
        if (entrada.isIntersecting) { entrada.target.classList.add('es-visible'); observador.unobserve(entrada.target); }
      });
    }, { threshold: 0.35 });
    aparece.forEach(function (el) { observador.observe(el); });
  } else {
    aparece.forEach(function (el) { el.classList.add('es-visible'); });
  }
})();
