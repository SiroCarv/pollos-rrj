@extends('layouts.app')
@section('titulo', 'Resumen del día')
@section('web')
<div class="barra-titulo">
    @include('partials.cabecera', ['titulo' => 'Resumen del día', 'dibujo' => 'grafico'])
    <a class="boton boton--claro" href="{{ route('resumen.index') }}" id="actualizar">Actualizar ahora</a>
</div>
<p>Fecha de trabajo: {{ $fecha->format('d/m/Y') }}</p>
<p class="ayuda" id="actualizado" aria-live="off">Actualizado hace 0 s · se actualiza cada {{ $cada }} s</p>

<div id="resumen" data-url="{{ route('resumen.datos') }}" data-cada="{{ $cada }}">
    @include('resumen._datos')
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/resumen.js') }}"></script>
@endpush
