@extends('sitio::laboratorio-muestra-base')

{{--
    LA MUESTRA DEL NUEVO DISEÑO — LA PORTADA (/experimentar-diseno/muestra)
    Lo ELEGIDO en el laboratorio (report, «Specifications to make an .html
    page…» y «Details for …/muestra», 2026-11-24/25):

      Letras Plaza · Barra B · Portada A con «Contáctanos» (chat en pantallas
      anchas, a #contacto en el teléfono) · Carrusel B (bordes: anterior y
      siguiente con pausa; centro: la imagen en grande; sin botones a la
      vista en el teléfono) · Quiénes somos A · Atención A · Gestión
      comunitaria A · Noticias A con «Hoy» en el teléfono (→ la muestra de
      noticias) · Contacto A (lista de redes) · Queremos escucharte A con
      «¿Prefieres hablar?» y alto fijo entre pasos · Pie A (dos columnas en el
      teléfono).

    El molde (tira, barra, pie, visor): laboratorio-muestra-base.blade.php.
--}}

@section('titulo', 'Muestra del nuevo diseño')
@section('nombre', 'Portada')

@section('tira-extra')
  @if ($hoy->isEmpty() && ! $simularHoy)
    <a class="lab-tira__extra" href="{{ route('sitio.laboratorio.muestra', ['ver-hoy' => 1]) }}">Ver «Hoy» con noticias</a>
  @elseif ($simularHoy)
    <a class="lab-tira__extra" href="{{ route('sitio.laboratorio.muestra') }}">«Hoy» simulado · quitar</a>
  @endif
@endsection

@section('contenido')
  @include('sitio::laboratorio.portada-elegida')
  @include('sitio::laboratorio.carrusel-b')
  @include('sitio::laboratorio.somos-a')
  @include('sitio::laboratorio.atencion-a')
  @include('sitio::laboratorio.comunidades-a')
  @include('sitio::laboratorio.noticias-a', ['conHoy' => true])
  @include('sitio::laboratorio.contacto-a')
  @include('sitio::laboratorio.escuchanos-a', ['otraVia' => true])
@endsection
