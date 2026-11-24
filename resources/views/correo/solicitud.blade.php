Nueva solicitud desde el sitio de La Casa del Pueblo

Nombre:      {!! $solicitud->nombre !!}
Localidad:   {!! $solicitud->localidad !!}
Teléfono:    {!! $solicitud->telefono !!}
Tema:        {!! $solicitud->tema !!}
Recibida:    {!! $solicitud->created_at?->format('d/m/Y H:i') !!}

{!! $solicitud->descripcion !!}

—
Se atiende y se marca como atendida en el panel → Solicitudes.
