<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\Filament\AdminPanelProvider::class,

    /*
     * EL MÓDULO DEL SITIO SE REGISTRA AQUÍ Y NO POR «PACKAGE DISCOVERY».
     *
     * Su código lo carga el autoload de la raíz (composer.json →
     * "CasaDelPueblo\\Sitio\\": "modules/casadelpueblo/src/"). No se instala
     * como paquete de Composer enlazado: vendor/ viaja en el repositorio y un
     * enlace de Windows no sobrevive a git, así que el servidor se quedaría sin
     * el sitio entero.
     */
    CasaDelPueblo\Sitio\Providers\SitioServiceProvider::class,
];
