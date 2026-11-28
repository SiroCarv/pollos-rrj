<?php

if (! function_exists('dinero')) {
    /** Bolivianos sin decimales cuando son enteros: 67 -> "67", 67.5 -> "67.50". */
    function dinero(float|int|string|null $valor): string
    {
        $v = (float) $valor;

        return fmod($v, 1.0) === 0.0 ? number_format($v, 0, '.', '') : number_format($v, 2, '.', '');
    }
}

if (! function_exists('foto')) {
    /** Dirección de la foto public/img/fotos/{nombre}.jpg|jpeg|png|webp, o null si no se puso ninguna. */
    function foto(string $nombre): ?string
    {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $tipo) {
            if (is_file(public_path("img/fotos/{$nombre}.{$tipo}"))) {
                return asset("img/fotos/{$nombre}.{$tipo}");
            }
        }

        return null;
    }
}

if (! function_exists('dibujo')) {
    /** Imagen de la interfaz: la foto propia con ese nombre si existe; si no, el dibujo del proyecto. */
    function dibujo(string $nombre): string
    {
        return foto($nombre) ?? asset("img/ilustraciones/{$nombre}.svg");
    }
}
