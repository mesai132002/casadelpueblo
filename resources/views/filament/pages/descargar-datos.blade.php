<x-filament-panels::page>
    {{ $this->form }}

    {{--
        Lo que se lleva el .zip, tabla por tabla, contado en la base de ESTA
        instalación. Se recalcula al marcar o desmarcar la casilla de Solicitudes.
    --}}
    <div style="margin-top:1.5rem;border:1px solid rgb(228 231 235);border-radius:.75rem;overflow:hidden">
        <div style="padding:.6rem .9rem;border-bottom:1px solid rgb(228 231 235);background:rgb(249 250 251);font-size:.75rem;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:rgb(100 116 139)">
            Lo que lleva la descarga
        </div>

        <table style="width:100%;border-collapse:collapse;font-size:.875rem">
            @foreach ($this->tablas() as $tabla => $filas)
                <tr style="border-top:1px solid rgb(241 243 245)">
                    <td style="padding:.45rem .9rem;font-family:ui-monospace,monospace">{{ $tabla }}</td>
                    <td style="padding:.45rem .9rem;text-align:right;color:rgb(100 116 139)">{{ number_format($filas) }} filas</td>
                </tr>
            @endforeach
        </table>
    </div>

    <div style="margin-top:1.5rem;font-size:.875rem;line-height:1.6;color:rgb(100 116 139)">
        <p><strong>Para qué sirve.</strong> Antes de preparar una nueva versión del sitio en la máquina de desarrollo, se baja este
            archivo y allí se carga con <code>php artisan sitio:traer-servidor archivo.zip</code>. Así lo que se corrigió en este panel
            viaja de vuelta con la siguiente versión en lugar de perderse.</p>
        <p style="margin-top:.6rem"><strong>No se queda en el servidor:</strong> el archivo se arma, se descarga a tu equipo y se borra.</p>
    </div>
</x-filament-panels::page>
