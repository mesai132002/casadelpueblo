<?php

namespace App\Http\Controllers;

use App\Models\Publicacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Noticias y actividades: el listado (/noticias) y la ficha de cada una
 * (/noticias/{slug}). La portada enseña las últimas en su sección #noticias.
 */
class PublicacionController extends Controller
{
    public function index(Request $peticion): View
    {
        // Texto o nada: `?tipo[]=x` no puede dar un 500 (Controller::filtro).
        $tipo = $this->filtro($peticion, 'tipo');

        // Los tipos salen de la tabla que administra el panel.
        $tipos = Publicacion::tipos();

        $consulta = Publicacion::query()
            ->publicadas()
            ->latest('publicada_en')
            ->latest('id');

        // Un tipo que no existe se ignora: quien llega con una dirección vieja
        // ve el listado entero, no un hueco.
        if (array_key_exists($tipo, $tipos)) {
            $consulta->where('tipo', $tipo);
        } else {
            $tipo = '';
        }

        return view('sitio::noticias.index', [
            'publicaciones' => $consulta
                ->paginate(config('sitio.publicaciones_por_pagina', 9))
                ->withQueryString(),
            'tipos' => $tipos,
            'tipoActivo' => $tipo,
        ]);
    }

    public function show(string $slug): View|RedirectResponse
    {
        $publicacion = Publicacion::query()
            ->publicadas()
            ->where('slug', $slug)
            ->first();

        // Una dirección que la ficha TUVO (se corrigió el título y su slug):
        // 301 a la de ahora. Si no, el 404 de siempre.
        if ($publicacion === null) {
            return Publicacion::redirigeDireccionVieja($slug);
        }

        return view('sitio::noticias.show', [
            'publicacion' => $publicacion,
            // Tres más, para no dejar la ficha sin salida.
            'relacionadas' => Publicacion::query()
                ->publicadas()
                ->whereKeyNot($publicacion->getKey())
                ->latest('publicada_en')
                ->limit(3)
                ->get(),
        ]);
    }
}
