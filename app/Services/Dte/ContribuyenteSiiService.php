<?php

namespace App\Services\Dte;

use Illuminate\Support\Facades\Http;

/**
 * Consulta la situación tributaria pública de un RUT en el SII a través de
 * API Gateway (apigateway.cl, producto "Info. Contribuyentes"). No requiere
 * credenciales del SII; cada consulta descuenta créditos de API Gateway (~0,005 por RUT).
 */
class ContribuyenteSiiService
{
    /** Largo máximo de GiroRecep en el esquema del SII. */
    const LARGO_GIRO = 40;

    /**
     * Datos del RUT guardados en dte_contribuyentes. Si no existen (o con
     * $forzar), consulta el SII una vez y los guarda. La dirección solo se
     * consulta si hay credenciales MiPyme configuradas.
     */
    public function obtener(string $rut, bool $forzar = false): \App\DteContribuyente
    {
        $rut = self::normalizarRut($rut);
        $registro = \App\DteContribuyente::firstOrNew(['rut' => $rut]);

        if ($forzar || !$registro->consultadoSituacion) {
            $r = $this->consultar($rut);
            $registro->fill([
                'razonSocial' => $r['razonSocial'],
                'inicioActividades' => $r['inicioActividades'],
                'giro' => $r['giro'],
                'actividades' => $r['actividades'],
                'consultadoSituacion' => now(),
            ]);
        }

        if (($forzar || !$registro->consultadoDireccion) && $this->mipymeConfigurado()) {
            $d = $this->consultarDireccion($rut);
            $registro->fill([
                'direccion' => $d['direccion'] ?? null,
                'comuna' => $d['comuna'] ?? null,
                'ciudad' => $d['ciudad'] ?? null,
                'consultadoDireccion' => now(),
            ]);
        }

        if ($registro->isDirty()) {
            $registro->save();
        }

        return $registro;
    }

    public function mipymeConfigurado(): bool
    {
        return \App\DteCredencialSii::activa() !== null;
    }

    /**
     * Dirección registrada en el SII, vía Portal MiPyme ("Información pública
     * de un contribuyente"). Autentica con RUT + clave tributaria de una
     * persona con acceso a la empresa emisora en el Portal MiPyme.
     *
     * @return array{direccion: ?string, comuna: ?string, ciudad: ?string}
     */
    public function consultarDireccion(string $rut): array
    {
        $credencial = \App\DteCredencialSii::activa();
        if (!$credencial) {
            throw new \RuntimeException('No hay credenciales del Portal MiPyme cargadas en la configuración de DTE.');
        }

        $rut = self::normalizarRut($rut);
        $url = rtrim(config('dte.apigateway.url'), '/') . '/api/v2/sii/mipyme/contribuyentes/info/'
            . $rut . '/' . config('dte.emisor.rut') . '/' . (int) config('dte.tipo_dte_default');

        $respuesta = Http::withHeaders(['Authorization' => 'Token ' . config('dte.apigateway.token')])
            ->accept('application/json')
            ->timeout(40)
            ->post($url, ['auth' => ['pass' => [
                'rut' => $credencial->rut,
                'clave' => $credencial->clave(),
            ]]]);

        $json = $respuesta->json() ?: [];
        if (!$respuesta->successful()) {
            $detalle = $json['message'] ?? $json['error'] ?? mb_substr($respuesta->body(), 0, 200);
            throw new \RuntimeException("API Gateway (MiPyme) respondió HTTP {$respuesta->status()}: {$detalle}");
        }

        $d = $json['data']['direcciones'][0] ?? [];
        $limpiar = function ($v) {
            return $v === null ? null : trim(preg_replace('/\s+/', ' ', html_entity_decode($v, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        };

        return [
            'direccion' => $limpiar($d['direccion'] ?? null),
            'comuna' => $limpiar($d['comuna'] ?? null),
            'ciudad' => $limpiar($d['ciudad'] ?? null),
        ];
    }

    /**
     * @return array{rut: string, razonSocial: ?string, inicioActividades: bool, giro: ?string, actividades: array}
     */
    public function consultar(string $rut): array
    {
        $token = config('dte.apigateway.token');
        if (!$token) {
            throw new \RuntimeException('Falta APIGATEWAY_TOKEN en el .env.');
        }

        $rut = self::normalizarRut($rut);
        if (!self::rutValido($rut)) {
            throw new \InvalidArgumentException("El RUT {$rut} no es válido.");
        }

        // El SII puede demorar hasta ~20 s en responder.
        $respuesta = Http::withHeaders(['Authorization' => 'Token ' . $token])
            ->accept('application/json')
            ->timeout(30)
            ->get(rtrim(config('dte.apigateway.url'), '/') . '/api/v2/sii/contribuyentes/situacion_tributaria/tercero/' . $rut);

        if ($respuesta->status() === 429) {
            throw new \RuntimeException('API Gateway: demasiadas consultas seguidas, intente en unos segundos.');
        }
        // Laravel 7: Response::json() no acepta clave, se lee el arreglo completo.
        $json = $respuesta->json() ?: [];
        if (!$respuesta->successful()) {
            $detalle = $json['message'] ?? $json['error'] ?? mb_substr($respuesta->body(), 0, 200);
            throw new \RuntimeException("API Gateway respondió HTTP {$respuesta->status()}: {$detalle}");
        }

        $data = $json['data'] ?? [];
        if (isset($data['razon_social'])) {
            // El SII entrega la razón social con entidades HTML (B&amp;C).
            $data['razon_social'] = html_entity_decode($data['razon_social'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $actividades = $data['actividades'] ?? [];

        // sii.cl usa como giro del receptor la glosa de la actividad
        // económica, recortada a 40 caracteres.
        $giro = null;
        if (!empty($data['inicio_actividades']) && !empty($actividades[0]['glosa'])) {
            $giro = mb_substr(trim($actividades[0]['glosa']), 0, self::LARGO_GIRO);
        }

        return [
            'rut' => $rut,
            'razonSocial' => $data['razon_social'] ?? null,
            'inicioActividades' => (bool) ($data['inicio_actividades'] ?? false),
            'giro' => $giro,
            'actividades' => array_map(function ($a) {
                return ['codigo' => $a['codigo'] ?? null, 'glosa' => $a['glosa'] ?? null];
            }, $actividades),
        ];
    }

    /** 12.345.678-k → 12345678-K */
    public static function normalizarRut(string $rut): string
    {
        $rut = strtoupper(preg_replace('/[^0-9kK]/', '', $rut));
        return strlen($rut) < 2 ? $rut : substr($rut, 0, -1) . '-' . substr($rut, -1);
    }

    public static function rutValido(string $rut): bool
    {
        if (!preg_match('/^(\d{1,8})-([\dK])$/', $rut, $m)) {
            return false;
        }
        $suma = 0;
        $factor = 2;
        for ($i = strlen($m[1]) - 1; $i >= 0; $i--) {
            $suma += $m[1][$i] * $factor;
            $factor = $factor === 7 ? 2 : $factor + 1;
        }
        $dv = 11 - ($suma % 11);
        $dv = $dv === 11 ? '0' : ($dv === 10 ? 'K' : (string) $dv);
        return $dv === $m[2];
    }
}
