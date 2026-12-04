<?php

namespace App\Services\Dte;

/**
 * CAF que omite la verificación de la firma del SII. Existe solo para
 * DTE_AMBIENTE=simulacion, donde se usan CAF generados localmente con
 * `php artisan dte:generar-credenciales-prueba`. Nunca usar en certificación
 * ni producción: ahí el CAF siempre debe validarse contra la llave del SII.
 */
class FoliosSimulacion extends \sasco\LibreDTE\Sii\Folios
{
    public function check()
    {
        return true;
    }
}
