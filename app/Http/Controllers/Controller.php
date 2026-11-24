<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * UN FILTRO DE LA DIRECCIÓN, SIEMPRE COMO TEXTO (2026-11-19).
     *
     * `?formato=libro` llega como texto, pero `?formato[]=libro` llega como
     * LISTA, y `(string)` sobre una lista es un error de PHP: la página
     * respondía 500 (visto en el otro sitio de este servidor). Nadie
     * llega así desde el sitio, pero un robot o un enlace mal copiado sí.
     *
     * Lo que no es texto se trata como «sin filtro», igual que un filtro que no
     * existe: se ve el listado entero. Lo usan /publicaciones (tipo, etiqueta) y
     * /productos (formato).
     */
    protected function filtro(Request $peticion, string $clave): string
    {
        $valor = $peticion->query($clave);

        return is_string($valor) ? $valor : '';
    }
}
