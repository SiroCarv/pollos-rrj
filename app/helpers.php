<?php

if (! function_exists('dinero')) {
    /** Bolivianos sin decimales cuando son enteros: 67 -> "67", 67.5 -> "67.50". */
    function dinero(float|int|string|null $valor): string
    {
        $v = (float) $valor;

        return fmod($v, 1.0) === 0.0 ? number_format($v, 0, '.', '') : number_format($v, 2, '.', '');
    }
}
