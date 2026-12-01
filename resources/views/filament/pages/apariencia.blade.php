<x-filament-panels::page>
    {{ $this->form }}

    {{--
        LA MUESTRA: un pedazo del sitio pintado con los colores ELEGIDOS en el
        formulario (aunque todavía no se guarden): la barra, la portada con
        «Contáctanos» y la cita, una sección blanca, una sección clara con
        «Hoy», una fecha y los botones del formulario, y el pie. Enseña los
        pares que de verdad se pintan juntos, no cuadraditos sueltos: un color
        solo nunca es legible ni ilegible, lo es sobre su fondo.

        Los nombres y la forma son los de casadelpueblo.css; los textos, los de
        fábrica del sitio. Las letras, las del sitio (Plaza).
    --}}
    @php
        $c = $this->paletaElegida();
        $v = \CasaDelPueblo\Sitio\Cms\Paleta::variables($c);
        $sinGuardar = $this->hayCambiosSinGuardar();
        $display = "font-family:'Alegreya',Georgia,serif;font-weight:800;letter-spacing:-.01em;line-height:1.05";
        $texto = "font-family:'Atkinson Hyperlegible',system-ui,sans-serif";
        $sombra = 'rgba('.$v['--sombra'].',.45)';
        $casa = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 11 12 4l8 7"/><path d="M6 9.5V20h12V9.5"/><path d="M10 20v-5h4v5"/></svg>';
    @endphp
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alegreya:ital,wght@0,800;1,700&family=Atkinson+Hyperlegible:wght@400;700&display=swap" rel="stylesheet">

    <section aria-label="Muestra del sitio con estos colores" style="margin-top:.5rem;border:1px solid rgb(228 231 235 / .5);border-radius:.75rem;overflow:hidden;{{ $texto }}">
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.5rem;padding:.6rem .9rem;border-bottom:1px solid rgb(228 231 235);background:rgb(249 250 251);font-size:.75rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:rgb(100 116 139)">
            <span>Así se verá el sitio con estos colores</span>
            @if ($sinGuardar)
                <span style="padding:.15rem .55rem;border-radius:999px;background:#FEF3C7;color:#92400E;letter-spacing:.04em">Sin guardar · el sitio aún no cambia</span>
            @else
                <span style="padding:.15rem .55rem;border-radius:999px;background:#DCFCE7;color:#166534;letter-spacing:.04em">Así está publicado</span>
            @endif
        </div>

        {{-- La barra --}}
        <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.7rem 1.25rem;background:#fff;border-bottom:1px solid #e4dfda">
            <span style="display:inline-flex;align-items:center;gap:.6rem">
                <span style="display:grid;place-items:center;width:34px;height:34px;border-radius:10px 10px 10px 3px;background:{{ $v['--guinda-relleno'] }};color:{{ $v['--oro'] }}">{!! $casa !!}</span>
                <span style="display:grid">
                    <span style="{{ $display }};font-size:1.05rem;color:{{ $v['--guinda-texto'] }}">La Casa del Pueblo</span>
                    <span style="font-size:.7rem;font-weight:700;color:#5d5853">Paso de Ovejas, Veracruz</span>
                </span>
            </span>
            <span style="padding:.3rem .9rem;border:2px solid #e4dfda;border-radius:999px;font-weight:700;font-size:.85rem;color:#343434">☰ Menú</span>
        </div>

        {{-- La portada --}}
        <div style="position:relative;background:{{ $v['--guinda-d'] }};color:#fff">
            <div style="height:9px;background:{{ $v['--guinda-relleno'] }};border-top:3px solid {{ $v['--oro'] }}"></div>
            <div style="display:flex;flex-wrap:wrap;align-items:flex-end;gap:1.5rem;padding:1.4rem 1.25rem 1.6rem">
                <div style="flex:1 1 300px">
                    <p style="font-size:.72rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:{{ $v['--oro'] }}">Paso de Ovejas, Veracruz</p>
                    <p style="margin-top:.5rem;{{ $display }};font-size:2.6rem;color:#fff">Aquí tu voz <span style="border-bottom:5px solid {{ $v['--oro'] }}">cuenta.</span></p>
                    <p style="margin-top:.7rem;max-width:30em;font-size:.95rem;line-height:1.5;color:{{ $v['--sobre-guinda-suave'] }}">Un espacio abierto para escuchar a las familias, recibir propuestas y brindar orientación.</p>
                    <span style="display:inline-flex;align-items:center;margin-top:1rem;padding:.65rem 1.4rem;border-radius:999px;background:{{ $v['--oro'] }};color:#2C2312;font-weight:700">Contáctanos</span>
                </div>
                <div style="flex:0 1 230px;padding:1rem 1rem .9rem;border-radius:22px 22px 22px 4px;background:{{ $v['--oro'] }};color:#2C2312;box-shadow:6px 6px 0 rgba(0,0,0,.22)">
                    <p style="font-family:'Alegreya',Georgia,serif;font-style:italic;font-weight:700;font-size:1.05rem;line-height:1.25">“Paso de Ovejas tiene historia, identidad, trabajo y mucho futuro.”</p>
                    <p style="margin-top:.4rem;font-size:.75rem;font-weight:700;opacity:.8">La Casa del Pueblo</p>
                </div>
            </div>
        </div>

        {{-- Una sección blanca --}}
        <div style="padding:1.4rem 1.25rem;background:#fff;color:#343434">
            <p style="display:flex;align-items:center;gap:.5rem;font-size:.72rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:{{ $v['--guinda-texto'] }}"><span style="width:22px;height:3px;border-radius:3px;background:{{ $v['--oro'] }}"></span>Quiénes somos</p>
            <p style="margin-top:.5rem;{{ $display }};font-size:1.7rem;color:{{ $v['--guinda'] }}">Un espacio abierto para nuestra gente.</p>
            <div style="display:flex;gap:.75rem;align-items:flex-start;margin-top:.9rem;max-width:34rem;padding:.8rem .9rem;border:2px solid {{ $v['--oro'] }};border-radius:14px 14px 14px 4px;font-size:.85rem;line-height:1.45">
                <span style="flex:none;display:grid;place-items:center;width:38px;height:38px;border-radius:11px 11px 11px 3px;background:{{ $v['--guinda-relleno'] }};color:{{ $v['--oro'] }}">{!! $casa !!}</span>
                <span><strong style="color:{{ $v['--guinda-texto'] }}">Transparencia:</strong> La Casa del Pueblo no es una oficina del Ayuntamiento.</span>
            </div>
        </div>

        {{-- Una sección clara: «Hoy», una fecha y los botones del formulario --}}
        <div style="padding:1.4rem 1.25rem;background:{{ $v['--sec'] }};color:#343434">
            <p style="{{ $display }};font-size:1.5rem;color:{{ $v['--guinda'] }}">Noticias y actividades</p>
            <div style="display:flex;flex-wrap:wrap;gap:.75rem;margin-top:.8rem">
                <div style="flex:1 1 220px;padding:.8rem 1rem;border-radius:14px;background:{{ $v['--guinda-relleno'] }};color:#fff">
                    <p style="font-size:.72rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:{{ $v['--oro'] }}">● Hoy</p>
                    <p style="margin-top:.2rem;{{ $display }};font-size:1.1rem">Jornada informativa en Tolome</p>
                </div>
                <div style="flex:1 1 220px;display:flex;gap:.75rem;align-items:center;padding:.7rem;border:1px solid #e4dfda;border-radius:14px;background:#fff">
                    <span style="flex:none;display:grid;justify-items:center;width:52px;padding:.45rem 0;border-radius:11px 11px 11px 3px;background:{{ $v['--guinda-relleno'] }};color:#fff;line-height:1">
                        <b style="font-family:'Alegreya',Georgia,serif;font-size:1.35rem">23</b><small style="margin-top:2px;font-size:.62rem;font-weight:700;letter-spacing:.08em;color:{{ $v['--oro'] }}">NOV</small>
                    </span>
                    <span style="display:grid;gap:.2rem">
                        <span style="justify-self:start;padding:.1rem .5rem;border-radius:999px;background:{{ $v['--sec'] }};color:{{ $v['--guinda-texto'] }};font-size:.62rem;font-weight:700;letter-spacing:.07em;text-transform:uppercase">Encuentro comunitario</span>
                        <span style="{{ $display }};font-size:1rem">Próximo encuentro comunitario</span>
                    </span>
                </div>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:.6rem;margin-top:1rem">
                <span style="display:inline-flex;align-items:center;padding:.55rem 1.3rem;border:2px solid {{ $v['--guinda-texto'] }};border-radius:999px;color:{{ $v['--guinda-texto'] }};font-weight:700;background:transparent">← Atrás</span>
                <span style="display:inline-flex;align-items:center;padding:.55rem 1.3rem;border:2px solid {{ $v['--guinda-relleno'] }};border-radius:999px;background:{{ $v['--guinda-relleno'] }};color:#fff;font-weight:700;box-shadow:0 10px 20px -14px {{ $sombra }}">Siguiente →</span>
            </div>
        </div>

        {{-- El pie --}}
        <div style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:1rem;padding:1.2rem 1.25rem;background:{{ $v['--guinda-d'] }};color:{{ $v['--sobre-guinda-suave'] }};font-size:.85rem">
            <div>
                <p style="{{ $display }};font-size:1.35rem;color:#fff">La Casa del Pueblo</p>
                <p style="margin-top:.2rem;font-size:.7rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:{{ $v['--oro'] }}">Secciones</p>
                <p style="margin-top:.2rem;color:{{ $v['--sobre-guinda-tenue'] }};font-size:.78rem">Este sitio no sustituye a las oficinas oficiales del Ayuntamiento.</p>
            </div>
            <span style="padding:.35rem .9rem;border:2px solid {{ $v['--oro'] }};border-radius:999px;color:#fff;font-weight:700">↑ Arriba</span>
        </div>
    </section>

    {{-- El contraste de cada par, en números (Paleta::CONTRASTES). 4.5:1 es el
         mínimo de la WCAG para texto normal; 3:1, para texto grande e íconos. --}}
    <div style="margin-top:.25rem;font-size:.8rem;color:rgb(100 116 139)">
        <p style="font-weight:600;margin-bottom:.4rem">Contraste de cada par con estos colores (mínimo recomendado entre paréntesis)</p>
        <ul>
            @foreach (\CasaDelPueblo\Sitio\Cms\Paleta::revision($c) as $fila)
                <li style="padding:.15rem 0">
                    {{ $fila['descripcion'] }}:
                    <strong style="color:{{ $fila['cumple'] ? 'rgb(21 128 61)' : 'rgb(220 38 38)' }}">{{ number_format($fila['razon'], 1) }}:1</strong>
                    ({{ number_format($fila['minimo'], 1) }}:1){{ $fila['cumple'] ? '' : ' — por debajo del mínimo' }}
                </li>
            @endforeach
        </ul>
    </div>
</x-filament-panels::page>
