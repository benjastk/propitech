<?php

namespace App\Http\Controllers;

use App\DteCertificado;
use App\DteFolio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

class DteConfiguracionController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $certificadoActivo = DteCertificado::where('activo', 1)->latest()->first();
        $foliosActivos = DteFolio::where('activo', 1)->orderBy('tipoDte')->get();
        $credencialSii = \App\DteCredencialSii::activa();

        return view('back-office.dte.configuracion', compact('user', 'certificadoActivo', 'foliosActivos', 'credencialSii'));
    }

    public function storeCredencialSii(Request $request)
    {
        $request->validate([
            'rut' => 'required|string|max:12',
            'clave' => 'required|string|max:100',
        ]);

        $rut = \App\Services\Dte\ContribuyenteSiiService::normalizarRut($request->input('rut'));
        if (!\App\Services\Dte\ContribuyenteSiiService::rutValido($rut)) {
            toastr()->error("El RUT {$rut} no es válido.");
            return back();
        }

        \App\DteCredencialSii::where('activo', 1)->update(['activo' => 0]);
        \App\DteCredencialSii::create([
            'rut' => $rut,
            'claveEncriptada' => Crypt::encryptString($request->input('clave')),
            'activo' => 1,
        ]);

        toastr()->success("Credenciales del Portal MiPyme guardadas para el RUT {$rut}.");
        return back();
    }

    public function storeCertificado(Request $request)
    {
        $request->validate([
            'certificado' => 'required|file|max:5120',
            'password' => 'required|string',
        ]);

        $contenido = file_get_contents($request->file('certificado')->getRealPath());
        $datosCertificado = [];
        if (!openssl_pkcs12_read($contenido, $datosCertificado, $request->input('password'))) {
            toastr()->error('No fue posible leer el certificado: verifique que el archivo sea un .pfx/.p12 válido y que la contraseña sea correcta.');
            return back();
        }

        $info = openssl_x509_parse($datosCertificado['cert']);
        $fechaVencimiento = isset($info['validTo_time_t']) ? date('Y-m-d', $info['validTo_time_t']) : null;

        $nombreArchivo = 'certificado_' . now()->format('Ymd_His') . '.p12';
        Storage::disk('local')->put('dte/certificados/' . $nombreArchivo, $contenido);

        DteCertificado::where('activo', 1)->update(['activo' => 0]);

        DteCertificado::create([
            'rutaArchivo' => 'dte/certificados/' . $nombreArchivo,
            'passwordEncriptado' => Crypt::encryptString($request->input('password')),
            'fechaVencimiento' => $fechaVencimiento,
            'activo' => 1,
        ]);

        toastr()->success('Certificado digital cargado correctamente' . ($fechaVencimiento ? " (vence el $fechaVencimiento)" : '') . '.');
        return back();
    }

    public function storeCaf(Request $request)
    {
        $request->validate([
            'caf' => 'required|file|max:2048',
        ]);

        $xmlCaf = file_get_contents($request->file('caf')->getRealPath());
        $Folios = \App\Services\Dte\DteEmisorService::cargarFolios($xmlCaf);

        if (!$Folios->getCaf()) {
            $errores = [];
            foreach (\sasco\LibreDTE\Log::readAll() as $log) {
                $errores[] = (string) $log;
            }
            toastr()->error('El archivo CAF no es válido o no pudo ser verificado contra el SII: ' . implode(' ', $errores));
            return back();
        }

        $tipoDte = $Folios->getTipo();
        $folioDesde = $Folios->getDesde();
        $folioHasta = $Folios->getHasta();

        $nombreArchivo = 'caf_' . $tipoDte . '_' . now()->format('Ymd_His') . '.xml';
        Storage::disk('local')->put('dte/caf/' . $nombreArchivo, $xmlCaf);

        DteFolio::where('tipoDte', $tipoDte)->where('activo', 1)->update(['activo' => 0]);

        DteFolio::create([
            'tipoDte' => $tipoDte,
            'folioDesde' => $folioDesde,
            'folioHasta' => $folioHasta,
            'folioSiguiente' => $folioDesde,
            'rutaArchivoCaf' => 'dte/caf/' . $nombreArchivo,
            'activo' => 1,
        ]);

        toastr()->success("CAF cargado correctamente: tipo DTE $tipoDte, folios $folioDesde al $folioHasta.");
        return back();
    }
}
