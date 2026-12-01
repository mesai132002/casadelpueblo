{{-- BARRA A · las pestañas de abajo (solo con marco angosto). Ícono + rótulo
     corto (texto NUEVO). → las cinco anclas --}}
<nav class="cp-pestanas" aria-label="Secciones">
  @foreach ($menu as $entrada)
    <a href="#{{ $entrada['ancla'] }}" @if ($loop->first) aria-current="true" @endif>
      @include('sitio::laboratorio.icono', ['i' => $entrada['icono']])
      <span class="lab-nuevo">{{ $entrada['corto'] }}</span>
    </a>
  @endforeach
</nav>
