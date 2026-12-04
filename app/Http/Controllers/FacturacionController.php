<?php

namespace App\Http\Controllers;

use App\Estado;
use App\EstadosPagosMandatarios;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Pantalla de facturación electrónica de comisiones de administración:
 * lista por mes/año los estados de pago mandatario VALIDADOS (facturables)
 * y los ya FACTURADOS, con sus datos de DTE.
 */
class FacturacionController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(config('dte.facturacion_habilitada'), 404);

        $user = Auth::user();

        $filtro = EstadosPagosMandatarios::selectRaw('year(fechaDePago) year, month(fechaDePago) month, count(*) data')
            ->groupBy('year', 'month')
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->get();

        if ($request->filled('filtro') && preg_match('#^(\d{1,2})/(\d{4})$#', $request->filtro, $m)) {
            $mes = (int) $m[1];
            $anio = (int) $m[2];
        } else {
            $mes = (int) date('n');
            $anio = (int) date('Y');
        }

        $idsEstados = array_filter([
            Estado::where('nombreEstado', 'VALIDADO')->value('idEstado'),
            Estado::where('nombreEstado', 'FACTURADO')->value('idEstado'),
        ]);

        $registros = EstadosPagosMandatarios::select(
                'estados_pagos_mandatarios.*',
                'estados.nombreEstado',
                'propiedades.direccion',
                'propiedades.numero',
                'propiedades.block',
                'mandatos_propiedad.rutPropietario',
                'mandatos_propiedad.nombrePropietario',
                'mandatos_propiedad.apellidoPropietario',
                'mandatos_propiedad.rutFacturacion',
                'planes.comisionAdministracion',
                'dte_documentos.folio as dteFolio',
                'dte_documentos.trackIdSii as dteTrackId',
                'dte_documentos.estadoSii as dteEstadoSii',
                'dte_documentos.respuestaSiiGlosa as dteGlosa'
            )
            ->join('estados', 'estados_pagos_mandatarios.idEstado', '=', 'estados.idEstado')
            ->join('mandatos_propiedad', 'estados_pagos_mandatarios.idMandatoPropiedad', '=', 'mandatos_propiedad.idMandatoPropiedad')
            ->join('planes', 'planes.id', '=', 'mandatos_propiedad.idPlan')
            ->join('propiedades', 'mandatos_propiedad.idPropiedad', '=', 'propiedades.id')
            ->leftJoin('dte_documentos', 'estados_pagos_mandatarios.idDteDocumento', '=', 'dte_documentos.id')
            ->whereIn('estados_pagos_mandatarios.idEstado', $idsEstados)
            ->whereMonth('estados_pagos_mandatarios.fechaDePago', '=', $mes)
            ->whereYear('estados_pagos_mandatarios.fechaDePago', '=', $anio)
            ->orderBy('mandatos_propiedad.nombrePropietario')
            ->orderBy('mandatos_propiedad.apellidoPropietario')
            ->get();

        return view('back-office.facturacion.index', compact('user', 'filtro', 'mes', 'anio', 'registros'));
    }
}
