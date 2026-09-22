<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Ambiente SII
    |--------------------------------------------------------------------------
    |
    | 'certificacion' apunta a los servidores de prueba del SII (Maullín) y
    | debe usarse mientras no se tenga un CAF de producción. 'produccion'
    | apunta a los servidores reales (Palena) y emite documentos tributarios
    | válidos y definitivos.
    |
    */

    'ambiente' => env('DTE_AMBIENTE', 'certificacion'),

    /*
    |--------------------------------------------------------------------------
    | Datos del emisor
    |--------------------------------------------------------------------------
    |
    | Datos de la empresa que emite los DTE. Fijos por configuración: no
    | cambian por request ni se editan desde una pantalla.
    |
    */

    'emisor' => [
        'rut' => env('DTE_EMISOR_RUT'),
        'razon_social' => env('DTE_EMISOR_RAZON_SOCIAL'),
        'giro' => env('DTE_EMISOR_GIRO'),
        'direccion' => env('DTE_EMISOR_DIRECCION'),
        'comuna' => env('DTE_EMISOR_COMUNA'),
        'codigo_actividad_economica' => env('DTE_EMISOR_ACTECO'),
        'resolucion_numero' => env('DTE_EMISOR_RESOLUCION_NUMERO', 0),
        'resolucion_fecha' => env('DTE_EMISOR_RESOLUCION_FECHA'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Tipo de documento por defecto
    |--------------------------------------------------------------------------
    |
    | 33 = Factura Afecta. Parametrizable a futuro si se necesita emitir otro
    | tipo de documento por la comisión de administración.
    |
    */

    'tipo_dte_default' => (int) env('DTE_TIPO_DEFAULT', 33),

    /*
    |--------------------------------------------------------------------------
    | Límite de líneas por factura agrupada
    |--------------------------------------------------------------------------
    */

    'max_lineas_agrupada' => 10,

];
