<?php

namespace App\Console\Commands;

use App\Services\Dte\ContribuyenteSiiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Carga inicial de datos del SII (giro, razón social y, si hay credenciales
 * MiPyme, dirección) para los propietarios que aún no los tienen guardados en
 * dte_contribuyentes. Cada RUT se consulta una sola vez; los ya guardados se
 * omiten salvo con --forzar.
 */
class DteCompletarGiros extends Command
{
    protected $signature = 'dte:completar-giros
                            {--rut=* : Consultar solo estos RUT}
                            {--limite=0 : Máximo de RUT a consultar (0 = todos)}
                            {--forzar : Volver a consultar aunque ya estén guardados}';

    protected $description = 'Consulta al SII (una vez por RUT) los datos de facturación de los propietarios y los guarda';

    public function handle(ContribuyenteSiiService $sii)
    {
        if (!config('dte.apigateway.token')) {
            $this->error('Falta APIGATEWAY_TOKEN en el .env.');
            return 1;
        }

        $ruts = collect($this->option('rut'));
        if ($ruts->isEmpty()) {
            $ruts = DB::table('mandatos_propiedad')->whereNotNull('rutPropietario')->distinct()->pluck('rutPropietario');
        }
        $ruts = $ruts->map(function ($r) {
            return ContribuyenteSiiService::normalizarRut($r);
        })->filter(function ($r) {
            return ContribuyenteSiiService::rutValido($r);
        })->unique()->values();

        if (!$this->option('forzar')) {
            $guardados = \App\DteContribuyente::whereIn('rut', $ruts)->whereNotNull('consultadoSituacion')->pluck('rut')->flip();
            $ruts = $ruts->reject(function ($r) use ($guardados) {
                return isset($guardados[$r]);
            })->values();
        }
        if ((int) $this->option('limite') > 0) {
            $ruts = $ruts->take((int) $this->option('limite'));
        }

        $this->info("RUT a consultar en el SII: {$ruts->count()}" . ($sii->mipymeConfigurado() ? ' (incluye dirección vía MiPyme)' : ' (sin dirección: faltan credenciales MiPyme)'));
        $bar = $this->output->createProgressBar($ruts->count());
        $conGiro = 0;
        $sinInicio = 0;
        $errores = [];
        foreach ($ruts as $rut) {
            try {
                $c = $sii->obtener($rut, (bool) $this->option('forzar'));
                $c->giro ? $conGiro++ : $sinInicio++;
            } catch (\Throwable $e) {
                $errores[] = "$rut: " . $e->getMessage();
            }
            $bar->advance();
            usleep(300000);
        }
        $bar->finish();
        $this->line('');
        $this->info("Guardados con giro: $conGiro · sin inicio de actividades: $sinInicio · errores: " . count($errores));
        foreach (array_slice($errores, 0, 10) as $e) {
            $this->line("  $e");
        }
        return 0;
    }
}
