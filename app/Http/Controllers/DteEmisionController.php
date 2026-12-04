<?php

namespace App\Http\Controllers;

use App\DteDocumento;
use App\Services\Dte\DteEmisorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DteEmisionController extends Controller
{
    public function __construct()
    {
        // Con DTE_FACTURACION_HABILITADA=false no se puede emitir ni operar
        // DTE aunque se entre por URL. Las consultas de datos al SII
        // (fichas de usuario y mandato) siguen disponibles.
        $this->middleware(function ($request, $next) {
            abort_unless(config('dte.facturacion_habilitada'), 404);
            return $next($request);
        })->only(['emitir', 'previsualizar', 'enviarSii', 'consultarEstado', 'descargarXml', 'actualizarDatosSii']);
    }

    public function emitir(Request $request, DteEmisorService $service)
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        try {
            [$documento, $errorEnvio] = $service->emitirYEnviar(
                $request->input('ids'),
                $request->input('rutFacturacion'),
                $request->boolean('recordarFacturarA')
            );
        } catch (\Throwable $e) {
            toastr()->error($e->getMessage());
            return back();
        }

        if ($errorEnvio) {
            toastr()->warning("Factura folio {$documento->folio} emitida, pero no se pudo enviar al SII: {$errorEnvio} Reintente con \"Enviar al SII\".");
        } else {
            toastr()->success("Factura folio {$documento->folio} emitida y enviada al SII (Track ID {$documento->trackIdSii}), total \${$documento->montoTotal}.");
        }

        return back();
    }

    public function previsualizar(Request $request, DteEmisorService $service)
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        try {
            return response()->json($service->previsualizar($request->input('ids'), $request->input('rutFacturacion')));
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /** Giro / razón social de un RUT según el SII (vía API Gateway). */
    public function consultarContribuyente($rut, \App\Services\Dte\ContribuyenteSiiService $sii)
    {
        try {
            // Usa lo guardado; solo consulta al SII si el RUT no tiene datos.
            return response()->json($sii->obtener($rut));
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /** Busca en los usuarios del sistema a la persona a la que se facturará. */
    public function buscarUsuarioFacturacion($rut)
    {
        $rut = \App\Services\Dte\ContribuyenteSiiService::normalizarRut($rut);
        if (!\App\Services\Dte\ContribuyenteSiiService::rutValido($rut)) {
            return response()->json(['error' => "El RUT {$rut} no es válido."], 422);
        }
        $usuario = \App\User::whereRaw("UPPER(REPLACE(rut, '.', '')) = ?", [$rut])->first(['id', 'name', 'apellido', 'rut']);
        if (!$usuario) {
            return response()->json(['error' => "No hay ningún usuario con RUT {$rut}. Cárguelo en Usuarios antes de facturarle."], 404);
        }
        return response()->json(['rut' => $rut, 'nombre' => trim($usuario->name . ' ' . $usuario->apellido)]);
    }

    /** Vuelve a consultar al SII los datos guardados de un RUT. */
    public function actualizarDatosSii($rut, DteEmisorService $service)
    {
        try {
            return response()->json($service->actualizarDatosSii($rut));
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    public function enviarSii($id, DteEmisorService $service)
    {
        $documento = DteDocumento::findOrFail($id);

        try {
            $service->enviarSii($documento);
            toastr()->success("DTE enviado al SII. Track ID: {$documento->trackIdSii}.");
        } catch (\Throwable $e) {
            toastr()->error($e->getMessage());
        }

        return back();
    }

    public function consultarEstado($id, DteEmisorService $service)
    {
        $documento = DteDocumento::findOrFail($id);

        try {
            $service->consultarEstado($documento);
            toastr()->success("Estado SII: {$documento->respuestaSiiGlosa}");
        } catch (\Throwable $e) {
            toastr()->error($e->getMessage());
        }

        return back();
    }

    public function descargarXml($id)
    {
        $documento = DteDocumento::findOrFail($id);

        if (!Storage::disk('local')->exists($documento->xmlPath)) {
            toastr()->error('El archivo XML de este DTE no fue encontrado.');
            return back();
        }

        return Storage::disk('local')->download(
            $documento->xmlPath,
            "dte_{$documento->tipoDte}_{$documento->folio}.xml"
        );
    }
}
