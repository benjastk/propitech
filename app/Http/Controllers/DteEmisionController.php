<?php

namespace App\Http\Controllers;

use App\DteDocumento;
use App\Services\Dte\DteEmisorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DteEmisionController extends Controller
{
    public function emitir(Request $request, DteEmisorService $service)
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        try {
            $documento = $service->emitir($request->input('ids'));
            toastr()->success("Factura emitida correctamente: folio {$documento->folio}, total \${$documento->montoTotal}.");
        } catch (\Throwable $e) {
            toastr()->error($e->getMessage());
        }

        return back();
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
