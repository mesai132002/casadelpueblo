{{-- La marca de las propuestas: el sello (con la forma de la burbuja de la
     portada) y el nombre con su lugar.
     → #inicio en la portada; desde las noticias de muestra, a la portada
       de muestra ($urlInicio). --}}
@php($aLaPortada = request()->routeIs('sitio.laboratorio.muestra.noticia*') ? $urlInicio : '#inicio')
<a class="cp-marca" href="{{ $aLaPortada }}">
  <span class="cp-marca__sello">@include('sitio::laboratorio.icono', ['i' => 'casa'])</span>
  <span class="cp-marca__texto">
    <span class="cp-marca__nombre">{!! $tx('general.marca.nombre') !!}</span>
    <small>{!! $tx('general.marca.lugar') !!}</small>
  </span>
</a>
