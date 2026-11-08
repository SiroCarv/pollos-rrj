@if (session('ok'))
    <div class="aviso aviso--ok" role="status">{{ session('ok') }}</div>
@endif
@php($mensajes = collect($errors->getBag('default')->toArray())->flatten())
@if ($mensajes->isNotEmpty())
    <div class="aviso aviso--error" role="alert">
        @foreach ($mensajes as $e)
            <div>{{ $e }}</div>
        @endforeach
    </div>
@endif
