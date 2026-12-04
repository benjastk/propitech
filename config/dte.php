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
    | válidos y definitivos. 'simulacion' emite, timbra y firma de verdad
    | pero nunca se conecta al SII: el envío solo valida el sobre contra el
    | esquema oficial y asigna un Track ID ficticio (SIM-...). Se usa con
    | credenciales de prueba: php artisan dte:generar-credenciales-prueba
    |
    */

    'ambiente' => env('DTE_AMBIENTE', 'certificacion'),

    /*
    |--------------------------------------------------------------------------
    | Módulo de facturación visible
    |--------------------------------------------------------------------------
    |
    | false (por defecto): se oculta el menú "Facturación" y se bloquean la
    | pantalla y las rutas de emisión. La configuración DTE y las consultas
    | de datos al SII siguen disponibles.
    |
    */

    'facturacion_habilitada' => (bool) env('DTE_FACTURACION_HABILITADA', false),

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

    /*
    |--------------------------------------------------------------------------
    | Giro del receptor por defecto
    |--------------------------------------------------------------------------
    |
    | Se usa cuando el propietario no tiene giro (personas naturales sin
    | inicio de actividades). Máximo 40 caracteres.
    |
    */

    'giro_receptor_default' => env('DTE_GIRO_RECEPTOR_DEFAULT', 'PARTICULAR'),

    /*
    |--------------------------------------------------------------------------
    | API Gateway (apigateway.cl) — consulta de giro por RUT
    |--------------------------------------------------------------------------
    */

    'apigateway' => [
        'url' => env('APIGATEWAY_URL', 'https://app.apigateway.cl'),
        'token' => env('APIGATEWAY_TOKEN'),
        // Las credenciales del Portal MiPyme (para traer la dirección del
        // receptor) se cargan en /dte/configuracion y se guardan
        // encriptadas en dte_credenciales_sii, no aquí.
    ],

    // El esquema del SII (DTE_v10.xsd) permite hasta 60 líneas de Detalle.
    'max_lineas_agrupada' => 60,

];
