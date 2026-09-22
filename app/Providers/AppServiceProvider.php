<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        // sasco/libredte usa LC_MESSAGES sin verificar su existencia al
        // traducir mensajes de error (lib/I18n.php). En Windows esa
        // constante no está definida por PHP (sí en Linux), lo que provoca
        // un fatal error en cualquier ruta de error de la librería
        // (folio inválido, CAF vencido, certificado no legible, etc.).
        if (!defined('LC_MESSAGES')) {
            define('LC_MESSAGES', 6);
        }
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        //
    }
}
