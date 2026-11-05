@if (session('ok'))
    <div class="aviso aviso--ok" role="status">{{ session('ok') }}</div>
@endif
@php
    // En "Barrio y lluvia" el aviso de barrio faltante se muestra como ventana (M09), no como banner.
    $mensajes = collect($errors->getBag('default')->toArray())
        ->reject(fn ($v, $k) => $k === 'zona_id' && request()->routeIs('pedidos.delivery'))->flatten();
@endphp
@if ($mensajes->isNotEmpty())
    <div class="aviso aviso--error" role="alert">
        @foreach ($mensajes as $e)
            <div>{{ $e }}</div>
        @endforeach
    </div>
@endif
