<?php

namespace App\Services\Dte;

use App\DteCertificado;
use App\DteDocumento;
use App\DteFolio;
use App\Estado;
use App\EstadosPagosMandatarios;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DteEmisorService
{
    /** RUT del SII, receptor de todo sobre EnvioDTE. */
    const RUT_SII = '60803000-K';

    public function __construct()
    {
        // Debe fijarse antes de cualquier llamada al SII (token, envío,
        // consulta); si no, LibreDTE apunta a producción por defecto.
        \sasco\LibreDTE\Sii::setAmbiente(
            config('dte.ambiente') === 'produccion'
                ? \sasco\LibreDTE\Sii::PRODUCCION
                : \sasco\LibreDTE\Sii::CERTIFICACION
        );
    }

    /**
     * Flujo completo de un solo click: genera, timbra y firma el DTE y lo
     * envía al SII. Si la emisión falla, no queda nada persistido. Si la
     * emisión resulta pero el envío falla, el DTE queda guardado con
     * estadoSii = 'error_envio' (el folio ya está usado) y se puede
     * reintentar con enviarSii() sin volver a emitir.
     *
     * @return array{0: DteDocumento, 1: ?string} documento y error de envío (null si se envió bien)
     */
    public function emitirYEnviar($idsEstadoPagoMandato, ?string $rutFacturarA = null, bool $recordarEnMandato = false): array
    {
        $documento = $this->emitir($idsEstadoPagoMandato, $rutFacturarA, $recordarEnMandato);

        try {
            $this->enviarSii($documento);
            return [$documento, null];
        } catch (\Throwable $e) {
            return [$documento->fresh(), $e->getMessage()];
        }
    }

    /**
     * Arma, timbra y firma un DTE (Factura Afecta) a partir de 1 a 10
     * estados de pago mandatario del mismo propietario, y deja todo
     * persistido. Todo ocurre bajo lock de las filas y del CAF para que dos
     * emisiones simultáneas no usen el mismo folio ni facturen dos veces el
     * mismo registro.
     *
     * @param \Illuminate\Support\Collection|array $idsEstadoPagoMandato
     * @param string|null $rutFacturarA     RUT elegido en el modal para facturar a otra persona
     *                                      (reemplaza el "Facturar a" del mandato solo en esta factura)
     * @param bool        $recordarEnMandato guardar ese RUT en los mandatos para próximas facturas
     */
    public function emitir($idsEstadoPagoMandato, ?string $rutFacturarA = null, bool $recordarEnMandato = false): DteDocumento
    {
        $ids = $this->normalizarIds($idsEstadoPagoMandato);

        $Certificado = DteCertificado::where('activo', 1)->first();
        if (!$Certificado) {
            throw new \RuntimeException('No hay certificado digital activo. Cárguelo en la configuración de DTE.');
        }

        $idEstadoValidado = Estado::where('nombreEstado', 'VALIDADO')->value('idEstado');
        $idEstadoFacturado = Estado::where('nombreEstado', 'FACTURADO')->value('idEstado');
        if (!$idEstadoFacturado) {
            throw new \RuntimeException('No existe el estado FACTURADO en el catálogo de estados.');
        }

        $tipoDte = (int) config('dte.tipo_dte_default');

        return DB::transaction(function () use ($ids, $Certificado, $idEstadoValidado, $idEstadoFacturado, $tipoDte, $rutFacturarA, $recordarEnMandato) {
            $filas = $this->filasParaFacturar($ids, $idEstadoValidado, true, $rutFacturarA);
            $primera = $filas->first();

            $Folio = DteFolio::where('tipoDte', $tipoDte)->where('activo', 1)->lockForUpdate()->first();
            if (!$Folio) {
                throw new \RuntimeException('No hay CAF activo para el tipo de documento configurado. Cárguelo en la configuración de DTE.');
            }
            if ($Folio->folioSiguiente > $Folio->folioHasta) {
                throw new \RuntimeException('Se agotaron los folios disponibles para este tipo de documento. Cargue un nuevo CAF.');
            }
            $folio = (int) $Folio->folioSiguiente;

            $detalle = $this->armarDetalle($filas);
            // Solo datos ya guardados: la emisión nunca consulta al SII.
            $receptor = $this->datosReceptor($primera, \App\DteContribuyente::where('rut', $primera->rutReceptor)->first());

            $factura = [
                'Encabezado' => [
                    'IdDoc' => [
                        'TipoDTE' => $tipoDte,
                        'Folio' => $folio,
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
                        'RUTRecep' => $receptor['rut'],
                        'RznSocRecep' => $receptor['razonSocial'],
                        'GiroRecep' => $receptor['giro'],
                        'DirRecep' => $receptor['direccion'],
                        'CmnaRecep' => $receptor['comuna'],
                    ],
                ],
                // comisionConIva es solo informativo (vista previa): no va al XML.
                'Detalle' => array_map(function ($linea) {
                    unset($linea['comisionConIva']);
                    return $linea;
                }, $detalle),
            ];

            $Firma = $this->firma($Certificado);
            $Folios = self::cargarFolios(Storage::disk('local')->get($Folio->rutaArchivoCaf));

            $Dte = new \sasco\LibreDTE\Sii\Dte($factura);
            if (!$Dte->timbrar($Folios)) {
                throw new \RuntimeException('No fue posible timbrar el DTE: ' . $this->ultimoError());
            }
            if (!$Dte->firmar($Firma)) {
                throw new \RuntimeException('No fue posible firmar el DTE: ' . $this->ultimoError());
            }

            $totales = $Dte->getDatos()['Encabezado']['Totales'];
            $rutaXml = 'dte/emitidos/' . now()->format('Y/m') . "/dte_{$tipoDte}_{$folio}.xml";
            Storage::disk('local')->put($rutaXml, $Dte->saveXML());

            $documento = DteDocumento::create([
                'tipoDte' => $tipoDte,
                'folio' => $folio,
                'rutReceptor' => $receptor['rut'],
                'razonSocialReceptor' => $receptor['razonSocial'],
                'giroReceptor' => $receptor['giro'],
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

            if ($recordarEnMandato && trim((string) $rutFacturarA) !== '') {
                // null si se eligió al propio propietario (= sin "Facturar a").
                DB::table('mandatos_propiedad')
                    ->whereIn('idMandatoPropiedad', $filas->pluck('idMandatoPropiedad')->unique())
                    ->update(['rutFacturacion' => $primera->facturaAOtro ? $primera->rutReceptor : null]);
            }

            return $documento;
        });
    }

    /**
     * Envuelve el DTE ya generado en un sobre EnvioDTE firmado (el SII no
     * acepta el DTE suelto), lo envía y guarda el Track ID obtenido.
     * Se puede llamar de nuevo para reintentar un envío fallido.
     */
    public function enviarSii(DteDocumento $documento): DteDocumento
    {
        if ($documento->trackIdSii) {
            throw new \RuntimeException("Este DTE ya fue enviado al SII (Track ID {$documento->trackIdSii}).");
        }

        $simulacion = $this->enSimulacion();
        if (!$simulacion) {
            $this->exigirSoap();
        }

        if (!$simulacion && !config('dte.emisor.resolucion_fecha')) {
            throw new \RuntimeException('Falta DTE_EMISOR_RESOLUCION_FECHA en el .env (en certificación: fecha de postulación, con DTE_EMISOR_RESOLUCION_NUMERO=0).');
        }

        $Certificado = DteCertificado::where('activo', 1)->first();
        if (!$Certificado) {
            throw new \RuntimeException('No hay certificado digital activo.');
        }
        $Firma = $this->firma($Certificado);

        $Dte = new \sasco\LibreDTE\Sii\Dte(Storage::disk('local')->get($documento->xmlPath));

        $EnvioDte = new \sasco\LibreDTE\Sii\EnvioDte();
        $EnvioDte->agregar($Dte);
        $EnvioDte->setFirma($Firma);
        $EnvioDte->setCaratula([
            'RutReceptor' => self::RUT_SII,
            'FchResol' => config('dte.emisor.resolucion_fecha') ?: date('Y-m-d'),
            'NroResol' => (int) config('dte.emisor.resolucion_numero'),
        ]);

        $xmlEnvio = $EnvioDte->generar();
        if (!$xmlEnvio) {
            $this->marcarErrorEnvio($documento, 'No fue posible generar el sobre EnvioDTE: ' . $this->ultimoError());
        }
        Storage::disk('local')->put(preg_replace('/\.xml$/', '_envio.xml', $documento->xmlPath), $xmlEnvio);

        if ($simulacion) {
            // Mismas validaciones locales que hace enviar() antes de llamar
            // al SII (esquema oficial EnvioDTE_v10.xsd), pero sin conectarse.
            if (!$EnvioDte->schemaValidate()) {
                $this->marcarErrorEnvio($documento, '[SIMULACIÓN] El sobre EnvioDTE no cumple el esquema del SII: ' . $this->ultimoError());
            }
            $documento->update([
                'trackIdSii' => 'SIM-' . now()->format('YmdHis') . '-' . $documento->id,
                'estadoSii' => 'simulado',
                'respuestaSiiGlosa' => '[SIMULACIÓN] Sobre firmado y válido contra el esquema; no se envió al SII.',
            ]);
            return $documento;
        }

        $trackId = $EnvioDte->enviar();
        if (!$trackId) {
            $this->marcarErrorEnvio($documento, 'El SII rechazó el envío: ' . $this->ultimoError());
        }

        $documento->update([
            'trackIdSii' => (string) $trackId,
            'estadoSii' => 'enviado',
            'respuestaSiiGlosa' => null,
        ]);

        return $documento;
    }

    /**
     * Consulta en el SII el estado del envío y actualiza el registro local.
     */
    public function consultarEstado(DteDocumento $documento): DteDocumento
    {
        if (!$documento->trackIdSii) {
            throw new \RuntimeException('Este documento aún no ha sido enviado al SII.');
        }

        if ($this->enSimulacion()) {
            $documento->update([
                'estadoSii' => 'simulado_ok',
                'respuestaSiiGlosa' => '[SIMULACIÓN] EPR Envío procesado (respuesta ficticia, no consultada al SII).',
            ]);
            return $documento;
        }

        $this->exigirSoap();

        $Certificado = DteCertificado::where('activo', 1)->first();
        if (!$Certificado) {
            throw new \RuntimeException('No hay certificado digital activo.');
        }

        $token = \sasco\LibreDTE\Sii\Autenticacion::getToken($this->firma($Certificado));
        if (!$token) {
            throw new \RuntimeException('No fue posible autenticar con el SII: ' . $this->ultimoError());
        }

        [$rutEmisor, $dv] = explode('-', config('dte.emisor.rut'));
        $estado = \sasco\LibreDTE\Sii::request('QueryEstUp', 'getEstUp', [$rutEmisor, $dv, $documento->trackIdSii, $token]);
        if ($estado === false) {
            throw new \RuntimeException('No fue posible consultar el estado en el SII: ' . $this->ultimoError());
        }

        $codigo = (string) $estado->xpath('/SII:RESPUESTA/SII:RESP_HDR/ESTADO')[0];
        $glosa = (string) $estado->xpath('/SII:RESPUESTA/SII:RESP_HDR/GLOSA')[0];
        $documento->update([
            'estadoSii' => $codigo ? strtolower($codigo) : $documento->estadoSii,
            'respuestaSiiGlosa' => trim("{$codigo} {$glosa}"),
        ]);

        return $documento;
    }

    private function firma(DteCertificado $Certificado): \sasco\LibreDTE\FirmaElectronica
    {
        return new \sasco\LibreDTE\FirmaElectronica([
            'data' => Storage::disk('local')->get($Certificado->rutaArchivo),
            'pass' => Crypt::decryptString($Certificado->passwordEncriptado),
        ]);
    }

    /**
     * Lo que se va a facturar, calculado exactamente igual que emitir() pero
     * sin emitir nada: para mostrarlo al usuario antes de confirmar.
     */
    public function previsualizar($idsEstadoPagoMandato, ?string $rutFacturarA = null): array
    {
        $ids = $this->normalizarIds($idsEstadoPagoMandato);
        $idEstadoValidado = Estado::where('nombreEstado', 'VALIDADO')->value('idEstado');
        $filas = $this->filasParaFacturar($ids, $idEstadoValidado, false, $rutFacturarA);
        $primera = $filas->first();

        // Datos del SII: se consultan solo la primera vez y quedan guardados.
        $avisoSii = null;
        $contribuyente = null;
        try {
            $contribuyente = app(ContribuyenteSiiService::class)->obtener($primera->rutReceptor);
        } catch (\Throwable $e) {
            $contribuyente = \App\DteContribuyente::where('rut', $primera->rutReceptor)->first();
            $avisoSii = 'No se pudieron obtener los datos del SII: ' . $e->getMessage();
        }
        $receptor = $this->datosReceptor($primera, $contribuyente);

        $detalle = $this->armarDetalle($filas);
        $lineas = [];
        foreach ($detalle as $linea) {
            $lineas[] = [
                'descripcion' => $linea['NmbItem'],
                'neto' => $linea['PrcItem'],
                'comisionConIva' => $linea['comisionConIva'],
            ];
        }

        // Misma fórmula que aplica LibreDTE al armar los Totales del DTE.
        $neto = array_sum(array_column($detalle, 'PrcItem'));
        $iva = (int) round($neto * 0.19);
        $total = $neto + $iva;

        return [
            'receptor' => $receptor,
            'datosSii' => $contribuyente ? [
                'consultado' => optional($contribuyente->consultadoSituacion)->format('d-m-Y H:i'),
                'inicioActividades' => $contribuyente->inicioActividades,
            ] : null,
            'avisoSii' => $avisoSii,
            'lineas' => $lineas,
            'comisionesConIva' => array_sum(array_column($detalle, 'comisionConIva')),
            'neto' => $neto,
            'iva' => $iva,
            'total' => $total,
        ];
    }

    private function normalizarIds($idsEstadoPagoMandato): \Illuminate\Support\Collection
    {
        $ids = collect($idsEstadoPagoMandato)->map(function ($id) {
            return (int) $id;
        })->unique()->values();
        $maxLineas = config('dte.max_lineas_agrupada');

        if ($ids->isEmpty()) {
            throw new \InvalidArgumentException('Debe seleccionar al menos un registro para facturar.');
        }
        if ($ids->count() > $maxLineas) {
            throw new \InvalidArgumentException("No se pueden facturar más de {$maxLineas} registros en una sola factura.");
        }

        return $ids;
    }

    /**
     * Lee y valida los registros a facturar. Con $bloquear = true (dentro de
     * la transacción de emitir) toma lock de las filas.
     */
    private function filasParaFacturar(\Illuminate\Support\Collection $ids, $idEstadoValidado, bool $bloquear, ?string $rutFacturarA = null): \Illuminate\Support\Collection
    {
        $query = DB::table('estados_pagos_mandatarios')
            ->select(
                'estados_pagos_mandatarios.idEstadoPagoMandato',
                'estados_pagos_mandatarios.idMandatoPropiedad',
                'estados_pagos_mandatarios.idEstado',
                'estados_pagos_mandatarios.idDteDocumento',
                'estados_pagos_mandatarios.montoComision',
                'estados_pagos_mandatarios.comisionCorretaje',
                'mandatos_propiedad.rutPropietario',
                'mandatos_propiedad.nombrePropietario',
                'mandatos_propiedad.apellidoPropietario',
                'mandatos_propiedad.giroPropietario',
                'mandatos_propiedad.razonSocialFacturaPropietario',
                'users.giro as giroUsuario',
                'users.razonSocialFactura as razonSocialUsuario',
                'mandatos_propiedad.direccionPropietario',
                'mandatos_propiedad.comunaPropietario',
                'mandatos_propiedad.rutFacturacion',
                'propiedades.direccion',
                'propiedades.numero',
                'propiedades.block'
            )
            ->join('mandatos_propiedad', 'estados_pagos_mandatarios.idMandatoPropiedad', '=', 'mandatos_propiedad.idMandatoPropiedad')
            ->join('propiedades', 'mandatos_propiedad.idPropiedad', '=', 'propiedades.id')
            ->leftJoin('users', 'mandatos_propiedad.idPropietario', '=', 'users.id')
            ->whereIn('estados_pagos_mandatarios.idEstadoPagoMandato', $ids)
            ->orderBy('estados_pagos_mandatarios.idEstadoPagoMandato');
        if ($bloquear) {
            $query->lockForUpdate();
        }
        $filas = $query->get();

        if ($filas->count() !== $ids->count()) {
            throw new \RuntimeException('Alguno de los registros seleccionados ya no existe.');
        }

        foreach ($filas as $fila) {
            if ($fila->idDteDocumento) {
                throw new \RuntimeException("El registro {$fila->idEstadoPagoMandato} ya fue facturado.");
            }
            if ((int) $fila->idEstado !== (int) $idEstadoValidado) {
                throw new \RuntimeException("El registro {$fila->idEstadoPagoMandato} no está en estado VALIDADO.");
            }
            if ($fila->montoComision <= 0 && $fila->comisionCorretaje <= 0) {
                throw new \RuntimeException("El registro {$fila->idEstadoPagoMandato} no tiene comisión ni corretaje a facturar.");
            }
        }

        // RUT elegido en el modal: reemplaza el "Facturar a" de los mandatos.
        // Si es el mismo propietario, se factura al propietario.
        if (trim((string) $rutFacturarA) !== '') {
            $rutFacturarA = ContribuyenteSiiService::normalizarRut($rutFacturarA);
            if (!ContribuyenteSiiService::rutValido($rutFacturarA)) {
                throw new \InvalidArgumentException("El RUT {$rutFacturarA} no es válido.");
            }
            foreach ($filas as $fila) {
                $fila->rutFacturacion = $rutFacturarA === ContribuyenteSiiService::normalizarRut($fila->rutPropietario) ? null : $rutFacturarA;
            }
        }

        foreach ($filas as $fila) {
            $this->aplicarFacturarA($fila);
        }

        if ($filas->pluck('rutReceptor')->unique()->count() > 1) {
            throw new \RuntimeException('Todos los registros seleccionados deben facturarse al mismo RUT (revise "Facturar a" en los mandatos).');
        }

        return $filas;
    }

    /**
     * Define el receptor de la factura de cada registro. Si el mandato tiene
     * "Facturar a" (rutFacturacion), los datos de receptor de la fila se
     * reemplazan por los de esa persona (ficha de usuario). La persona debe
     * existir en `users`. Se conserva el propietario en propietarioOriginal.
     */
    private function aplicarFacturarA($fila): void
    {
        $fila->propietarioOriginal = trim($fila->nombrePropietario . ' ' . $fila->apellidoPropietario);

        if (!trim((string) $fila->rutFacturacion)) {
            $fila->rutReceptor = ContribuyenteSiiService::normalizarRut($fila->rutPropietario);
            $fila->facturaAOtro = false;
            return;
        }

        $rut = ContribuyenteSiiService::normalizarRut($fila->rutFacturacion);
        $persona = DB::table('users')
            ->leftJoin('comuna', 'comuna.id', '=', 'users.idComuna')
            ->whereRaw("UPPER(REPLACE(users.rut, '.', '')) = ?", [$rut])
            ->orderBy('users.id')
            ->first(['users.name', 'users.apellido', 'users.giro', 'users.razonSocialFactura', 'users.direccion', 'users.numero', 'comuna.nombre as comuna']);
        if (!$persona) {
            throw new \RuntimeException("No hay ningún usuario con RUT {$rut} para facturarle. Cárguelo en Usuarios.");
        }

        $fila->rutReceptor = $rut;
        $fila->facturaAOtro = true;
        $fila->nombrePropietario = $persona->name;
        $fila->apellidoPropietario = $persona->apellido;
        $fila->giroUsuario = $persona->giro;
        $fila->razonSocialUsuario = $persona->razonSocialFactura;
        // La copia en el mandato es del propietario: no aplica a otra persona.
        $fila->giroPropietario = null;
        $fila->razonSocialFacturaPropietario = null;
        $fila->direccionPropietario = trim($persona->direccion . ' ' . $persona->numero);
        $fila->comunaPropietario = $persona->comuna;
    }

    /**
     * Líneas en neto, como las facturas emitidas en sii.cl. Por cada registro
     * van hasta dos líneas: "Adm …" (montoComision) y "Corretaje …"
     * (comisionCorretaje), ambas con IVA incluido en origen. El neto total es
     * round(suma / 1,19) y la diferencia de redondeo entre líneas se carga a
     * la última. El SII calcula IVA = neto × 19%, así que en algunos montos
     * el total puede quedar ±$1 de la suma (igual que hoy en sii.cl).
     */
    private function armarDetalle(\Illuminate\Support\Collection $filas): array
    {
        $detalle = [];
        foreach ($filas as $fila) {
            $propiedad = preg_replace('/\s+/', ' ', trim($fila->direccion . ' ' . $fila->numero . ' ' . $fila->block));
            $conceptos = [
                'Adm' => (int) $fila->montoComision,
                'Corretaje' => (int) $fila->comisionCorretaje,
            ];
            foreach ($conceptos as $prefijo => $montoConIva) {
                if ($montoConIva <= 0) {
                    continue;
                }
                $detalle[] = [
                    // NmbItem admite máx. 80 caracteres en el esquema del SII.
                    'NmbItem' => mb_substr($prefijo . ' ' . $propiedad, 0, 80),
                    'QtyItem' => 1,
                    'PrcItem' => (int) round($montoConIva / 1.19),
                    'comisionConIva' => $montoConIva,
                ];
            }
        }

        $maxLineas = (int) config('dte.max_lineas_agrupada');
        if (count($detalle) > $maxLineas) {
            throw new \RuntimeException('La factura tendría ' . count($detalle) . " líneas (comisiones + corretajes) y el SII permite máximo {$maxLineas}. Seleccione menos registros.");
        }

        $netoTotal = (int) round(array_sum(array_column($detalle, 'comisionConIva')) / 1.19);
        $detalle[count($detalle) - 1]['PrcItem'] += $netoTotal - array_sum(array_column($detalle, 'PrcItem'));

        return $detalle;
    }

    /**
     * Datos del receptor que van al SII, con su origen. Prioridades:
     *  - razón social: ficha del usuario (carga manual) → SII → mandato → nombre
     *  - giro:         ficha del usuario → SII → mandato → giro por defecto
     *  - dirección/comuna: SII (Portal MiPyme) → mandato
     * Los largos se recortan a los máximos del esquema del SII.
     */
    private function datosReceptor($fila, ?\App\DteContribuyente $sii): array
    {
        $primero = function (array $opciones) {
            foreach ($opciones as $origen => $valor) {
                $valor = trim((string) $valor);
                if ($valor !== '') {
                    return [$valor, $origen];
                }
            }
            return [null, null];
        };

        [$razonSocial] = $primero([
            'ficha' => $fila->razonSocialUsuario,
            'sii' => optional($sii)->razonSocial,
            'mandato' => $fila->razonSocialFacturaPropietario,
            'nombre' => $fila->nombrePropietario . ' ' . $fila->apellidoPropietario,
        ]);
        [$giro, $origenGiro] = $primero([
            'ficha' => $fila->giroUsuario,
            'sii' => optional($sii)->giro,
            'mandato' => $fila->giroPropietario,
            'defecto' => config('dte.giro_receptor_default'),
        ]);
        $siiConDireccion = $sii && trim((string) $sii->direccion) !== '' && trim((string) $sii->comuna) !== '';
        $direccion = $siiConDireccion ? $sii->direccion : $fila->direccionPropietario;
        $comuna = $siiConDireccion ? $sii->comuna : $fila->comunaPropietario;

        if (!trim((string) $direccion) || !trim((string) $comuna)) {
            throw new \RuntimeException($fila->facturaAOtro
                ? "{$fila->rutReceptor} no tiene dirección y/o comuna (ni en el SII ni en su ficha de usuario). Complétela en Usuarios antes de facturar."
                : 'El propietario no tiene dirección y/o comuna (ni en el SII ni en el mandato). Complétela en el mandato antes de facturar.');
        }

        return [
            'rut' => $fila->rutReceptor, // normalizado: el SII exige K mayúscula
            'razonSocial' => mb_substr($razonSocial, 0, 100),
            'giro' => mb_substr($giro, 0, ContribuyenteSiiService::LARGO_GIRO),
            'origenGiro' => ($origenGiro === 'defecto' && $sii && $sii->consultadoSituacion && !$sii->inicioActividades)
                ? 'sin_actividades' : $origenGiro,
            'direccion' => mb_substr(trim(preg_replace('/\s+/', ' ', $direccion)), 0, 70),
            'comuna' => mb_substr(trim($comuna), 0, 20),
            // Sin SII: la de otra persona sale de su ficha; la del propietario, del mandato.
            'origenDireccion' => $siiConDireccion ? 'sii' : ($fila->facturaAOtro ? 'ficha' : 'mandato'),
            'facturaAOtro' => (bool) $fila->facturaAOtro,
            'propietario' => $fila->propietarioOriginal,
        ];
    }

    /** Vuelve a consultar al SII los datos de un RUT y actualiza lo guardado. */
    public function actualizarDatosSii(string $rut): \App\DteContribuyente
    {
        return app(ContribuyenteSiiService::class)->obtener($rut, true);
    }

    /**
     * Carga un CAF. Fuera de simulación se valida su firma contra la llave
     * pública del SII; en simulación se acepta el CAF de prueba local.
     */
    public static function cargarFolios(string $xmlCaf): \sasco\LibreDTE\Sii\Folios
    {
        return config('dte.ambiente') === 'simulacion'
            ? new FoliosSimulacion($xmlCaf)
            : new \sasco\LibreDTE\Sii\Folios($xmlCaf);
    }

    /** DTE_AMBIENTE=simulacion: emite y firma de verdad, pero nunca contacta al SII. */
    private function enSimulacion(): bool
    {
        return config('dte.ambiente') === 'simulacion';
    }

    private function exigirSoap(): void
    {
        if (!extension_loaded('soap')) {
            throw new \RuntimeException('La extensión soap no está habilitada en el servidor; no es posible comunicarse con el SII.');
        }
    }

    private function marcarErrorEnvio(DteDocumento $documento, string $mensaje): void
    {
        $documento->update(['estadoSii' => 'error_envio', 'respuestaSiiGlosa' => $mensaje]);
        throw new \RuntimeException($mensaje);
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
