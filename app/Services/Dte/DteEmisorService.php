<?php

namespace App\Services\Dte;

use App\DteCertificado;
use App\DteDocumento;
use App\DteFolio;
use App\Estado;
use App\EstadosPagosMandatarios;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DteEmisorService
{
    /**
     * Arma, timbra y firma un DTE (Factura Afecta) a partir de 1 a 10
     * estados de pago mandatario del mismo propietario, y deja todo
     * persistido. El envío al SII se hace aparte con enviarSii(), ya que
     * requiere la extensión soap habilitada en el servidor.
     *
     * @param Collection|array $idsEstadoPagoMandato
     */
    public function emitir($idsEstadoPagoMandato): DteDocumento
    {
        $ids = collect($idsEstadoPagoMandato)->unique()->values();
        $maxLineas = config('dte.max_lineas_agrupada');

        if ($ids->isEmpty()) {
            throw new \InvalidArgumentException('Debe seleccionar al menos un registro para facturar.');
        }
        if ($ids->count() > $maxLineas) {
            throw new \InvalidArgumentException("No se pueden facturar más de {$maxLineas} registros en una sola factura.");
        }

        $filas = DB::table('estados_pagos_mandatarios')
            ->select(
                'estados_pagos_mandatarios.idEstadoPagoMandato',
                'estados_pagos_mandatarios.idEstado',
                'estados_pagos_mandatarios.idDteDocumento',
                'estados_pagos_mandatarios.montoComision',
                'mandatos_propiedad.rutPropietario',
                'mandatos_propiedad.nombrePropietario',
                'mandatos_propiedad.apellidoPropietario',
                'mandatos_propiedad.giroPropietario',
                'mandatos_propiedad.razonSocialFacturaPropietario',
                'mandatos_propiedad.direccionPropietario',
                'mandatos_propiedad.comunaPropietario',
                'propiedades.direccion',
                'propiedades.numero'
            )
            ->join('mandatos_propiedad', 'estados_pagos_mandatarios.idMandatoPropiedad', '=', 'mandatos_propiedad.idMandatoPropiedad')
            ->join('propiedades', 'mandatos_propiedad.idPropiedad', '=', 'propiedades.id')
            ->whereIn('estados_pagos_mandatarios.idEstadoPagoMandato', $ids)
            ->get();

        if ($filas->count() !== $ids->count()) {
            throw new \RuntimeException('Alguno de los registros seleccionados ya no existe.');
        }

        $idEstadoValidado = Estado::where('nombreEstado', 'VALIDADO')->value('idEstado');
        foreach ($filas as $fila) {
            if ((int) $fila->idEstado !== (int) $idEstadoValidado) {
                throw new \RuntimeException("El registro {$fila->idEstadoPagoMandato} no está en estado VALIDADO.");
            }
            if ($fila->idDteDocumento) {
                throw new \RuntimeException("El registro {$fila->idEstadoPagoMandato} ya fue facturado.");
            }
            if ($fila->montoComision <= 0) {
                throw new \RuntimeException("El registro {$fila->idEstadoPagoMandato} no tiene comisión a facturar.");
            }
        }

        if ($filas->pluck('rutPropietario')->unique()->count() > 1) {
            throw new \RuntimeException('Todos los registros seleccionados deben ser del mismo propietario (RUT).');
        }

        $primera = $filas->first();
        if (empty($primera->giroPropietario)) {
            throw new \RuntimeException('El propietario no tiene giro registrado. Complételo en el mandato antes de facturar.');
        }

        $tipoDte = (int) config('dte.tipo_dte_default');

        $Folio = DteFolio::where('tipoDte', $tipoDte)->where('activo', 1)->first();
        if (!$Folio) {
            throw new \RuntimeException('No hay CAF activo para el tipo de documento configurado. Cárguelo en la configuración de DTE.');
        }
        if ($Folio->folioSiguiente > $Folio->folioHasta) {
            throw new \RuntimeException('Se agotaron los folios disponibles para este tipo de documento. Cargue un nuevo CAF.');
        }

        $Certificado = DteCertificado::where('activo', 1)->first();
        if (!$Certificado) {
            throw new \RuntimeException('No hay certificado digital activo. Cárguelo en la configuración de DTE.');
        }

        $detalle = [];
        foreach ($filas as $fila) {
            $neto = (int) round($fila->montoComision / 1.19);
            $detalle[] = [
                'NmbItem' => 'Comisión administración - ' . trim($fila->direccion . ' ' . $fila->numero),
                'QtyItem' => 1,
                'PrcItem' => $neto,
            ];
        }

        $razonSocialReceptor = $primera->razonSocialFacturaPropietario
            ?: trim($primera->nombrePropietario . ' ' . $primera->apellidoPropietario);

        $factura = [
            'Encabezado' => [
                'IdDoc' => [
                    'TipoDTE' => $tipoDte,
                    'Folio' => $Folio->folioSiguiente,
                ],
                'Emisor' => [
                    'RUTEmisor' => config('dte.emisor.rut'),
                    'RznSoc' => config('dte.emisor.razon_social'),
                    'GiroEmis' => config('dte.emisor.giro'),
                    'Acteco' => (int) config('dte.emisor.codigo_actividad_economica'),
                    'DirOrigen' => config('dte.emisor.direccion'),
                    'CmnaOrigen' => config('dte.emisor.comuna'),
                ],
                'Receptor' => [
                    'RUTRecep' => $primera->rutPropietario,
                    'RznSocRecep' => $razonSocialReceptor,
                    'GiroRecep' => $primera->giroPropietario,
                    'DirRecep' => $primera->direccionPropietario ?: config('dte.emisor.direccion'),
                    'CmnaRecep' => $primera->comunaPropietario ?: config('dte.emisor.comuna'),
                ],
            ],
            'Detalle' => $detalle,
        ];

        $Firma = new \sasco\LibreDTE\FirmaElectronica([
            'data' => Storage::disk('local')->get($Certificado->rutaArchivo),
            'pass' => Crypt::decryptString($Certificado->passwordEncriptado),
        ]);
        $Folios = new \sasco\LibreDTE\Sii\Folios(Storage::disk('local')->get($Folio->rutaArchivoCaf));

        $Dte = new \sasco\LibreDTE\Sii\Dte($factura);
        if (!$Dte->timbrar($Folios)) {
            throw new \RuntimeException('No fue posible timbrar el DTE: ' . $this->ultimoError());
        }
        if (!$Dte->firmar($Firma)) {
            throw new \RuntimeException('No fue posible firmar el DTE: ' . $this->ultimoError());
        }

        $totales = $Dte->getDatos()['Encabezado']['Totales'];
        $xml = $Dte->saveXML();
        $rutaXml = 'dte/emitidos/' . now()->format('Y/m') . "/dte_{$tipoDte}_{$Folio->folioSiguiente}.xml";
        Storage::disk('local')->put($rutaXml, $xml);

        $idEstadoFacturado = Estado::where('nombreEstado', 'FACTURADO')->value('idEstado');

        return DB::transaction(function () use ($filas, $Folio, $tipoDte, $totales, $razonSocialReceptor, $primera, $rutaXml, $idEstadoFacturado) {
            $documento = DteDocumento::create([
                'tipoDte' => $tipoDte,
                'folio' => $Folio->folioSiguiente,
                'rutReceptor' => $primera->rutPropietario,
                'razonSocialReceptor' => $razonSocialReceptor,
                'giroReceptor' => $primera->giroPropietario,
                'montoNeto' => $totales['MntNeto'],
                'montoIva' => $totales['IVA'],
                'montoTotal' => $totales['MntTotal'],
                'estadoSii' => 'generado',
                'xmlPath' => $rutaXml,
                'fechaEmision' => now(),
                'idUsuarioEmisor' => auth()->id(),
            ]);

            EstadosPagosMandatarios::whereIn('idEstadoPagoMandato', $filas->pluck('idEstadoPagoMandato'))
                ->update([
                    'idDteDocumento' => $documento->id,
                    'idEstado' => $idEstadoFacturado,
                ]);

            $Folio->increment('folioSiguiente');

            return $documento;
        });
    }

    /**
     * Envía un DTE ya generado al SII y guarda el Track ID obtenido.
     * Requiere la extensión soap habilitada en el servidor.
     */
    public function enviarSii(DteDocumento $documento): DteDocumento
    {
        if (!extension_loaded('soap')) {
            throw new \RuntimeException('La extensión soap no está habilitada en el servidor; no es posible enviar al SII.');
        }

        $Certificado = DteCertificado::where('activo', 1)->first();
        if (!$Certificado) {
            throw new \RuntimeException('No hay certificado digital activo.');
        }

        \sasco\LibreDTE\Sii::setAmbiente(
            config('dte.ambiente') === 'produccion'
                ? \sasco\LibreDTE\Sii::PRODUCCION
                : \sasco\LibreDTE\Sii::CERTIFICACION
        );

        $firmaConfig = [
            'data' => Storage::disk('local')->get($Certificado->rutaArchivo),
            'pass' => Crypt::decryptString($Certificado->passwordEncriptado),
        ];

        $token = \sasco\LibreDTE\Sii\Autenticacion::getToken($firmaConfig);
        if (!$token) {
            throw new \RuntimeException('No fue posible autenticar con el SII: ' . $this->ultimoError());
        }

        $xml = Storage::disk('local')->get($documento->xmlPath);
        $rutEmisor = config('dte.emisor.rut');

        $result = \sasco\LibreDTE\Sii::enviar($rutEmisor, $rutEmisor, $xml, $token);
        if ($result === false || $result->STATUS != '0') {
            $glosa = $this->ultimoError();
            $documento->update(['estadoSii' => 'error_envio', 'respuestaSiiGlosa' => $glosa]);
            throw new \RuntimeException('El SII rechazó el envío: ' . $glosa);
        }

        $documento->update([
            'trackIdSii' => (string) $result->TRACKID,
            'estadoSii' => 'enviado',
        ]);

        return $documento;
    }

    /**
     * Consulta en el SII el estado de un DTE ya enviado y actualiza el
     * registro local. Requiere la extensión soap habilitada.
     */
    public function consultarEstado(DteDocumento $documento): DteDocumento
    {
        if (!extension_loaded('soap')) {
            throw new \RuntimeException('La extensión soap no está habilitada en el servidor; no es posible consultar al SII.');
        }
        if (!$documento->trackIdSii) {
            throw new \RuntimeException('Este documento aún no ha sido enviado al SII.');
        }

        $Certificado = DteCertificado::where('activo', 1)->first();
        if (!$Certificado) {
            throw new \RuntimeException('No hay certificado digital activo.');
        }

        $firmaConfig = [
            'data' => Storage::disk('local')->get($Certificado->rutaArchivo),
            'pass' => Crypt::decryptString($Certificado->passwordEncriptado),
        ];

        $token = \sasco\LibreDTE\Sii\Autenticacion::getToken($firmaConfig);
        if (!$token) {
            throw new \RuntimeException('No fue posible autenticar con el SII: ' . $this->ultimoError());
        }

        [$rutEmisor, $dv] = explode('-', config('dte.emisor.rut'));
        $estado = \sasco\LibreDTE\Sii::request('QueryEstUp', 'getEstUp', [$rutEmisor, $dv, $documento->trackIdSii, $token]);
        if ($estado === false) {
            throw new \RuntimeException('No fue posible consultar el estado en el SII: ' . $this->ultimoError());
        }

        $glosa = (string) $estado->xpath('/SII:RESPUESTA/SII:RESP_HDR/GLOSA')[0];
        $documento->update(['respuestaSiiGlosa' => $glosa]);

        return $documento;
    }

    private function ultimoError(): string
    {
        $mensajes = [];
        foreach (\sasco\LibreDTE\Log::readAll() as $log) {
            $mensajes[] = (string) $log;
        }
        return implode(' | ', $mensajes) ?: 'Error desconocido.';
    }
}
