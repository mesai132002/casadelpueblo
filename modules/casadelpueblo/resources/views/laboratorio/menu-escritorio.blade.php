{{-- El menú completo de escritorio (solo con marco ancho). → las cinco anclas --}}
<nav class="cp-barra__menu" aria-label="Principal">
  @foreach ($menu as $entrada)
    <a href="#{{ $entrada['ancla'] }}">{!! $tx($entrada['clave']) !!}</a>
  @endforeach
</nav>
