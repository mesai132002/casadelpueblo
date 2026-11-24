<?php

namespace App\Filament\Campos;

use Filament\Actions\Action;

/**
 * LA BARRA DE GUARDAR, SIEMPRE A LA VISTA (2026-11-12).
 *
 * «Guardar cambios, Cancelar, Ver en el sitio, Compartir y Borrar están
 * separados y tengo que subir o bajar para pulsarlos.» Guardar y Cancelar
 * vivían al pie del formulario y los otros tres en la cabecera: a media
 * página no se veía ninguno.
 *
 * LO QUE HACE ESTE RASGO, en las pantallas de edición de Publicaciones,
 * Eventos y Casos de éxito:
 *
 *   1. La barra del pie se queda PEGADA al borde de abajo de la ventana
 *      mientras el formulario sigue (es la opción `stickyFormActions` de
 *      Filament; cada página pone `$formActionsAreSticky = true`, porque un
 *      rasgo no puede redeclarar esa propiedad estática).
 *   2. En esa barra, además de «Guardar cambios» y «Cancelar», van «Ver en el
 *      sitio» y «Compartir», con las mismas condiciones que en la cabecera
 *      (solo si la ficha está visible: un enlace a un 404 es peor que nada).
 *
 * «BORRAR» SE QUEDA SOLO ARRIBA, a propósito: es lo único que no se deshace, y
 * tenerlo pegado junto a «Guardar» es invitar a pulsarlo sin querer.
 *
 * Y Ctrl + S (⌘ + S en Mac) guarda desde cualquier parte del formulario: lo
 * trae Filament de fábrica.
 *
 * Los nombres de las acciones (`verEnElSitioBarra`, `compartirBarra`) son
 * distintos de los de la cabecera (`ver`, `compartir`) para que Filament no
 * confunda una con otra.
 */
trait BarraFijaDeEdicion
{
    /**
     * La dirección pública de la ficha, o null si todavía no se ve en el
     * sitio (borrador, o con fecha futura). Sale de EsFichaPublica, que
     * comparten las cuatro fichas: la misma regla que el listado público.
     */
    protected function urlEnElSitio(): ?string
    {
        $ficha = $this->getRecord();

        return method_exists($ficha, 'estaEnElSitio') && $ficha->estaEnElSitio()
            ? $ficha->urlDeFicha()
            : null;
    }

    /**
     * @return array<int, Action>
     */
    protected function getFormActions(): array
    {
        $ficha = $this->getRecord();

        return [
            ...parent::getFormActions(),

            Action::make('verEnElSitioBarra')
                ->label('Ver en el sitio')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (): ?string => $this->urlEnElSitio(), shouldOpenInNewTab: true)
                ->visible(fn (): bool => $this->urlEnElSitio() !== null),

            Action::make('compartirBarra')
                ->label('Compartir')
                ->icon('heroicon-o-share')
                ->color('gray')
                ->visible(fn (): bool => method_exists($ficha, 'estaEnElSitio') && $ficha->estaEnElSitio())
                ->alpineClickHandler(fn (): string => CamposDeFicha::guionDeCompartir(
                    $ficha->enlaceParaCompartir(),
                    (string) $ficha->titulo,
                )),
        ];
    }
}
