<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Genera un certificado digital autofirmado (.pfx) y un CAF falso para
 * probar la emisión de DTE en local sin certificado ni folios reales.
 * Los archivos resultantes NO sirven ante el SII: solo para DTE_AMBIENTE=simulacion.
 */
class DteGenerarCredencialesPrueba extends Command
{
    protected $signature = 'dte:generar-credenciales-prueba
                            {--rut-firmante=11111111-1 : RUT de la persona "dueña" del certificado}
                            {--password=prueba123 : Clave del .pfx}
                            {--tipo=33 : Tipo de DTE del CAF}
                            {--desde=1 : Primer folio}
                            {--hasta=100 : Último folio}';

    protected $description = 'Genera certificado .pfx autofirmado y CAF falso para DTE_AMBIENTE=simulacion';

    public function handle()
    {
        if (config('dte.ambiente') !== 'simulacion') {
            $this->error('Solo disponible con DTE_AMBIENTE=simulacion (ambiente actual: ' . config('dte.ambiente') . ').');
            return 1;
        }

        $rutEmisor = config('dte.emisor.rut');
        if (!$rutEmisor) {
            $this->error('Falta DTE_EMISOR_RUT en el .env: el CAF se genera para ese RUT.');
            return 1;
        }

        $opensslConfig = $this->opensslConfig();
        $dir = 'dte/prueba';

        // 1) Certificado autofirmado. LibreDTE toma el RUT del firmante desde
        //    subject.serialNumber cuando no viene la extensión de la Ley 19.799.
        $clave = openssl_pkey_new($opensslConfig + ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        if (!$clave) {
            $this->error('openssl_pkey_new falló: ' . openssl_error_string());
            return 1;
        }
        $csr = openssl_csr_new([
            'countryName' => 'CL',
            'organizationName' => 'PRUEBA SIMULACION DTE',
            'commonName' => 'FIRMANTE DE PRUEBA',
            'serialNumber' => $this->option('rut-firmante'),
        ], $clave, $opensslConfig);
        $cert = openssl_csr_sign($csr, null, $clave, 365, $opensslConfig);
        openssl_pkcs12_export($cert, $pfx, $clave, $this->option('password'));
        Storage::disk('local')->put("$dir/certificado_prueba.pfx", $pfx);

        // 2) CAF falso: misma estructura que entrega el SII, IDK=100
        //    (el que LibreDTE reconoce como certificación) y llaves propias.
        $claveCaf = openssl_pkey_new($opensslConfig + ['private_key_bits' => 1024, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($claveCaf, $privadaCafPem, null, $opensslConfig);
        $detalles = openssl_pkey_get_details($claveCaf);

        $tipo = (int) $this->option('tipo');
        $desde = (int) $this->option('desde');
        $hasta = (int) $this->option('hasta');
        $razonSocial = htmlspecialchars(mb_substr((string) config('dte.emisor.razon_social'), 0, 40), ENT_XML1);
        $modulo = base64_encode($detalles['rsa']['n']);
        $exponente = base64_encode($detalles['rsa']['e']);
        $fecha = date('Y-m-d');

        $da = "<DA><RE>{$rutEmisor}</RE><RS>{$razonSocial}</RS><TD>{$tipo}</TD><RNG><D>{$desde}</D><H>{$hasta}</H></RNG>"
            . "<FA>{$fecha}</FA><RSAPK><M>{$modulo}</M><E>{$exponente}</E></RSAPK><IDK>100</IDK></DA>";
        openssl_sign($da, $firmaDa, $claveCaf, OPENSSL_ALGO_SHA1);

        $caf = '<?xml version="1.0"?>' . "\n"
            . '<AUTORIZACION><CAF version="1.0">' . $da
            . '<FRMA algoritmo="SHA1withRSA">' . base64_encode($firmaDa) . '</FRMA></CAF>'
            . '<RSASK>' . trim($privadaCafPem) . '</RSASK>'
            . '<RSAPUBK>' . trim($detalles['key']) . '</RSAPUBK></AUTORIZACION>';
        Storage::disk('local')->put("$dir/caf_prueba_{$tipo}.xml", $caf);

        $base = storage_path('app/' . $dir);
        $this->info('Credenciales de PRUEBA generadas (no válidas ante el SII):');
        $this->line("  Certificado: {$base}/certificado_prueba.pfx  (clave: {$this->option('password')}, RUT firmante: {$this->option('rut-firmante')})");
        $this->line("  CAF:         {$base}/caf_prueba_{$tipo}.xml  (tipo {$tipo}, folios {$desde}-{$hasta}, emisor {$rutEmisor})");
        $this->line('Súbalos en /dte/configuracion.');
        return 0;
    }

    /** En Windows PHP no encuentra openssl.cnf por sí solo. */
    private function opensslConfig(): array
    {
        if (getenv('OPENSSL_CONF')) {
            return [];
        }
        $cnf = dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf';
        return is_file($cnf) ? ['config' => $cnf] : [];
    }
}
