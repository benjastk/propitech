@extends('back-office.layouts.app')
@section('css')
<link rel="stylesheet" href="{{ url('css/dataTables.bootstrap.min.css') }}">
<style>
    .dataTables_length { float: left; }
    .pagination { float: right; }
    .paginate_button {
        border: 1px solid black;
        padding: 6px;
        border-radius: 5px;
        background-color: #2a3042;
        color: white !important;
        font-weight: 500;
    }
    .contenedor::-webkit-scrollbar { -webkit-appearance: none; }
    .contenedor::-webkit-scrollbar:vertical { width: 10px; }
    .contenedor::-webkit-scrollbar:horizontal { height: 10px; }
    .contenedor::-webkit-scrollbar-button { display: none; }
    .contenedor::-webkit-scrollbar-thumb { background-color: #556ee6; border-radius: 20px; border: 2px solid #f1f2f3; }
    .contenedor::-webkit-scrollbar-track { border-radius: 10px; }
</style>
@endsection
@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <div class="page-title-box d-flex align-items-center justify-content-between">
                            <h4 class="mb-0 font-size-18">Facturación de comisiones</h4>
                            @if(config('dte.ambiente') === 'simulacion')
                            <span class="badge badge-warning font-size-12">MODO SIMULACIÓN: no se envía nada al SII</span>
                            @elseif(config('dte.ambiente') === 'certificacion')
                            <span class="badge badge-info font-size-12">Ambiente de certificación SII (pruebas)</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="row align-items-end">
                    <div class="col-md-4">
                        <form method="GET" action="{{ route('facturacion.index') }}">
                            <div class="form-row align-items-end">
                                <div class="form-group col-7">
                                    <label>Mes y año</label>
                                    <select name="filtro" class="form-control" required>
                                        @foreach ($filtro as $f)
                                        <option value="{{ $f->month }}/{{ $f->year }}" {{ ((int) $f->month === $mes && (int) $f->year === $anio) ? 'selected' : '' }}>{{ $f->month }} / {{ $f->year }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group col-5">
                                    <button type="submit" class="btn btn-block btn-primary btn-sm"><i class="fa fa-search"></i> Buscar</button>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="col-md-3 form-group">
                        <button type="button" id="btnFacturarIndividual" class="btn btn-block btn-info btn-sm"><i class="fa fa-file-invoice-dollar"></i> Emitir factura individual</button>
                    </div>
                    <div class="col-md-3 form-group">
                        <button type="button" id="btnFacturarAgrupada" class="btn btn-block btn-dark btn-sm"><i class="fa fa-layer-group"></i> Emitir factura agrupada</button>
                    </div>
                </div>

                @php
                    $pendientes = $registros->filter(function ($r) { return !$r->idDteDocumento && ($r->montoComision > 0 || $r->comisionCorretaje > 0); });
                    // Monto a facturar = comisión + corretaje (ambos con IVA incluido).
                    $aFacturar = function ($r) { return max((int) $r->montoComision, 0) + max((int) $r->comisionCorretaje, 0); };
                    $facturados = $registros->filter(function ($r) { return $r->idDteDocumento; });
                @endphp
                <div class="row">
                    <div class="col-md-4">
                        <div class="card mini-stats-wid"><div class="card-body">
                            <p class="text-muted font-weight-medium mb-1">Pendientes de facturar</p>
                            <h4 class="mb-0">{{ $pendientes->count() }} <small class="text-muted">· ${{ number_format($pendientes->sum($aFacturar), 0, '', '.') }}</small></h4>
                        </div></div>
                    </div>
                    <div class="col-md-4">
                        <div class="card mini-stats-wid"><div class="card-body">
                            <p class="text-muted font-weight-medium mb-1">Facturados</p>
                            <h4 class="mb-0">{{ $facturados->count() }} <small class="text-muted">· ${{ number_format($facturados->sum($aFacturar), 0, '', '.') }}</small></h4>
                        </div></div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive contenedor">
                                    <table id="tabla-facturacion" class="table table-centered table-hover">
                                        <thead class="thead-light">
                                            <tr>
                                                <th></th>
                                                <th>Rut Propietario</th>
                                                <th>Propietario</th>
                                                <th>Propiedad</th>
                                                <th>Monto A Pagar</th>
                                                <th>Comisión (IVA incl.)</th>
                                                <th>%</th>
                                                <th>Comisión de Corretaje</th>
                                                <th>Monto A Liquidar Propietario</th>
                                                <th>Estado</th>
                                                <th>DTE</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        @foreach ($registros as $r)
                                            @php
                                                // RUT al que se emite la factura: "Facturar a" del mandato o el propietario.
                                                $rutReceptor = \App\Services\Dte\ContribuyenteSiiService::normalizarRut($r->rutFacturacion ?: $r->rutPropietario);
                                            @endphp
                                            <tr>
                                                <td>
                                                    @if(!$r->idDteDocumento && ($r->montoComision > 0 || $r->comisionCorretaje > 0))
                                                    <input type="checkbox" class="check-facturar" value="{{ $r->idEstadoPagoMandato }}" data-rut="{{ $rutReceptor }}">
                                                    @endif
                                                </td>
                                                <td>{{ $r->rutPropietario }}</td>
                                                <td>
                                                    {{ $r->nombrePropietario }} {{ $r->apellidoPropietario }}
                                                    @if($r->rutFacturacion)
                                                    <br><span class="badge badge-info" title="Facturar a otra persona (mandato)">Facturar a: {{ $r->rutFacturacion }}</span>
                                                    @endif
                                                </td>
                                                <td>{{ $r->direccion }} {{ $r->numero }} @if($r->block) - {{ $r->block }} @endif</td>
                                                <td>${{ number_format($r->montoAPagar, 0, '', '.') }}</td>
                                                <td>@if($r->montoComision < 0) $0 @else ${{ number_format($r->montoComision, 0, '', '.') }} @endif</td>
                                                <td>{{ $r->comisionAdministracion }}</td>
                                                <td>${{ number_format($r->comisionCorretaje, 0, '', '.') }}</td>
                                                <td>${{ number_format($r->montoALiquidarPropietario, 0, '', '.') }}</td>
                                                <td>{{ $r->nombreEstado }}</td>
                                                <td class="text-center">
                                                    @if($r->idDteDocumento)
                                                        @php
                                                            $badgeDte = $r->dteEstadoSii == 'error_envio' ? 'danger' : ($r->dteTrackId ? 'success' : 'warning');
                                                        @endphp
                                                        <span class="badge badge-{{ $badgeDte }}" title="{{ $r->dteGlosa }}">Folio {{ $r->dteFolio }} · {{ $r->dteEstadoSii }}</span>
                                                    @elseif($r->montoComision <= 0 && $r->comisionCorretaje <= 0)
                                                        <span class="text-muted">Sin comisión</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="dropdown" style="text-align: right;">
                                                        <button class="btn btn-primary btn-sm dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                            Seleccione Acción
                                                        </button>
                                                        <div class="dropdown-menu">
                                                        @if($r->idDteDocumento)
                                                            <a class="dropdown-item" href="{{ route('dte.descargarXml', $r->idDteDocumento) }}"><i class="fa fa-file-code"></i> Descargar XML DTE</a>
                                                            @if($r->dteTrackId)
                                                            <form method="POST" action="{{ route('dte.consultarEstado', $r->idDteDocumento) }}" style="display:inline">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item"><i class="fa fa-sync"></i> Consultar estado SII</button>
                                                            </form>
                                                            @else
                                                            <form method="POST" action="{{ route('dte.enviarSii', $r->idDteDocumento) }}" style="display:inline">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item"><i class="fa fa-paper-plane"></i> Enviar al SII</button>
                                                            </form>
                                                            @endif
                                                        @elseif($r->montoComision > 0 || $r->comisionCorretaje > 0)
                                                            <a class="dropdown-item btn-facturar-fila" href="#" data-id="{{ $r->idEstadoPagoMandato }}"><i class="fa fa-file-invoice-dollar"></i> Emitir factura</a>
                                                        @else
                                                            <span class="dropdown-item-text text-muted">Sin acciones</span>
                                                        @endif
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div> <!-- container-fluid -->
        </div>

        <div class="modal fade" id="facturar" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Emitir factura</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3 p-2 border rounded" id="bloqueFacturarA">
                            <button type="button" id="btnMostrarFacturarA" class="btn btn-outline-info btn-sm"><i class="fa fa-user-friends"></i> Facturar a otra persona</button>
                            <div id="formFacturarA" style="display:none">
                                <div class="form-inline">
                                    <input type="text" id="inputFacturarA" class="form-control form-control-sm mr-2" placeholder="RUT 12345678-9" style="width:150px">
                                    <button type="button" id="btnAplicarFacturarA" class="btn btn-info btn-sm mr-2"><i class="fa fa-search"></i> Buscar y aplicar</button>
                                    <button type="button" id="btnQuitarFacturarA" class="btn btn-link btn-sm mr-2">Quitar (facturar al propietario)</button>
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="chkRecordarFacturarA">
                                        <label class="form-check-label small" for="chkRecordarFacturarA">Recordar en el mandato para próximas facturas</label>
                                    </div>
                                </div>
                                <div id="facturarAInfo" class="small mt-1 text-muted">La persona debe estar registrada en Usuarios; sus datos de facturación se toman del SII.</div>
                            </div>
                        </div>
                        <div id="previewFacturaCargando" class="text-center"><i class="fa fa-spinner fa-spin"></i> Calculando detalle de la factura...</div>
                        <div id="previewFacturaError" class="alert alert-danger" style="display:none"></div>
                        <div id="previewFactura" style="display:none">
                            <h6 class="mb-1">Datos del receptor que se enviarán al SII</h6>
                            <div id="pfFacturaAOtro" class="alert alert-info py-1 small mb-2" style="display:none"></div>
                            <table class="table table-sm table-borderless mb-2">
                                <tr><th style="width:140px">RUT receptor</th><td id="pfRut"></td></tr>
                                <tr><th>Razón social</th><td id="pfRazonSocial"></td></tr>
                                <tr><th>Giro</th><td><span id="pfGiro"></span> <small id="pfOrigenGiro" class="text-muted"></small></td></tr>
                                <tr><th>Dirección</th><td><span id="pfDireccion"></span> <small id="pfOrigenDireccion" class="text-muted"></small></td></tr>
                                <tr><th>Comuna</th><td id="pfComuna"></td></tr>
                            </table>
                            <div class="small mb-2">
                                <span id="pfDatosSii" class="text-muted"></span>
                                <button type="button" id="btnGiroSii" class="btn btn-link btn-sm p-0 ml-1"><i class="fa fa-sync"></i> Actualizar datos SII</button>
                                <div id="pfGiroInfo"></div>
                            </div>
                            <table class="table table-sm table-bordered">
                                <thead class="thead-light">
                                    <tr><th>Detalle</th><th class="text-right">Neto</th><th class="text-right">Monto (IVA incl.)</th></tr>
                                </thead>
                                <tbody id="pfLineas"></tbody>
                                <tfoot>
                                    <tr><th colspan="2" class="text-right">Neto</th><td class="text-right" id="pfNeto"></td></tr>
                                    <tr><th colspan="2" class="text-right">IVA 19%</th><td class="text-right" id="pfIva"></td></tr>
                                    <tr><th colspan="2" class="text-right">Total factura</th><th class="text-right" id="pfTotal"></th></tr>
                                </tfoot>
                            </table>
                            <div id="pfDiferencia" class="alert alert-warning py-1" style="display:none"></div>
                            <small class="text-muted">Las comisiones ya incluyen IVA: cada línea se factura en neto (como en sii.cl) y el SII calcula el IVA sobre el neto. En algunos montos el total puede diferir en $1 de la suma de comisiones.</small>
                        </div>
                        <hr>
                        <strong style="color: red">*Se emitirá un DTE real y se enviará automáticamente al SII. Esta acción no se puede deshacer.</strong>
                    </div>
                    <div class="modal-footer">
                        <form method="POST" action="{{ route('dte.emitir') }}" id="formFacturar">
                            @csrf
                            <div id="idsAFacturarContainer"></div>
                            <input type="hidden" name="rutFacturacion" id="hidRutFacturacion" value="">
                            <input type="hidden" name="recordarFacturarA" id="hidRecordarFacturarA" value="0">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                            <button type="submit" id="btnConfirmarFactura" class="btn btn-success" disabled onclick="this.disabled=true; this.innerHTML='Emitiendo...'; this.form.submit();">Emitir factura</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <footer class="footer">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-6">
                        <script>document.write(new Date().getFullYear())</script> © Propitech.
                    </div>
                </div>
            </div>
        </footer>
    </div>
@endsection
@section('script')
<script src="{{ url('js/jquery.dataTables.min.js') }}"></script>
<script src="{{ url('js/dataTables.bootstrap.min.js') }}"></script>
<script>
    $(document).ready(function () {
        var tabla = $('#tabla-facturacion').DataTable({
            order: [[ 2, 'asc' ]],
            columnDefs: [{ orderable: false, targets: [0, 11] }]
        });

        // El layout no carga toastr de forma global: se usa si existe, si no alert().
        function avisar(msg) {
            if (window.toastr) { toastr.error(msg); } else { alert(msg); }
        }

        // DataTables saca del DOM las filas de otras páginas: se leen con su API.
        function seleccionados() {
            return tabla.$('input.check-facturar:checked');
        }

        function formatoPesos(monto) {
            return '$' + Number(monto).toLocaleString('es-CL');
        }

        var idsModal = [];
        var rutFacturarA = ''; // RUT elegido en el modal ('' = usar el del mandato / propietario)

        $('#btnMostrarFacturarA').click(function () {
            $(this).hide();
            $('#formFacturarA').show();
            $('#inputFacturarA').focus();
        });

        $('#btnAplicarFacturarA').click(function () {
            var rut = $.trim($('#inputFacturarA').val());
            if (!rut) { $('#facturarAInfo').attr('class', 'small mt-1 text-danger').text('Ingrese un RUT.'); return; }
            var $btn = $(this).prop('disabled', true);
            $('#facturarAInfo').attr('class', 'small mt-1 text-muted').text('Buscando en Usuarios...');
            $.ajax({
                url: "{{ url('/dte/usuario-facturacion') }}/" + encodeURIComponent(rut),
                method: 'GET',
                dataType: 'json'
            }).done(function (u) {
                $('#inputFacturarA').val(u.rut);
                $('#facturarAInfo').attr('class', 'small mt-1 text-success').text('Se facturará a: ' + u.nombre + ' (' + u.rut + ').');
                abrirModalFacturar(idsModal, u.rut);
            }).fail(function (xhr) {
                var json = null;
                try { json = JSON.parse(xhr.responseText); } catch (e) {}
                $('#facturarAInfo').attr('class', 'small mt-1 text-danger').text((json && (json.error || json.message)) || ('Error al buscar (HTTP ' + xhr.status + ').'));
            }).always(function () { $btn.prop('disabled', false); });
        });

        $('#btnQuitarFacturarA').click(function () {
            $('#inputFacturarA').val('');
            $('#chkRecordarFacturarA').prop('checked', false).trigger('change');
            $('#facturarAInfo').attr('class', 'small mt-1 text-muted').text('Se usa el "Facturar a" del mandato (o el propietario).');
            abrirModalFacturar(idsModal, '');
        });

        $('#chkRecordarFacturarA').change(function () {
            $('#hidRecordarFacturarA').val(this.checked ? '1' : '0');
        });

        var origenesGiro = {
            ficha: '(ficha del propietario)',
            sii: '(SII)',
            mandato: '(mandato)',
            defecto: '(por defecto: sin giro registrado)',
            sin_actividades: '(por defecto: según el SII no tiene inicio de actividades)'
        };
        var origenesDireccion = { sii: '(SII)', mandato: '(mandato)', ficha: '(ficha de usuario)' };

        $('#btnGiroSii').click(function () {
            var $btn = $(this).prop('disabled', true);
            $('#pfGiroInfo').attr('class', 'text-muted').text('Consultando al SII (puede tardar hasta 20 segundos)...');
            $.ajax({
                url: "{{ url('/dte/contribuyente') }}/" + encodeURIComponent($('#pfRut').text()) + '/actualizar',
                method: 'POST',
                data: { _token: "{{ csrf_token() }}" },
                dataType: 'json'
            }).done(function () {
                abrirModalFacturar(idsModal, rutFacturarA); // recalcula con los datos recién guardados
            }).fail(function (xhr) {
                var json = null;
                try { json = JSON.parse(xhr.responseText); } catch (e) {}
                $('#pfGiroInfo').attr('class', 'small text-danger').text((json && (json.error || json.message)) || ('Error al consultar el SII (HTTP ' + xhr.status + ').'));
            }).always(function () { $btn.prop('disabled', false); });
        });

        // rut: undefined = apertura nueva (se reinicia "Facturar a"); '' o RUT = recálculo.
        function abrirModalFacturar(ids, rut) {
            idsModal = ids;
            if (rut === undefined) {
                rutFacturarA = '';
                $('#inputFacturarA').val('');
                $('#chkRecordarFacturarA').prop('checked', false);
                $('#hidRecordarFacturarA').val('0');
                $('#formFacturarA').hide();
                $('#btnMostrarFacturarA').show();
                $('#facturarAInfo').attr('class', 'small mt-1 text-muted').text('La persona debe estar registrada en Usuarios; sus datos de facturación se toman del SII.');
            } else {
                rutFacturarA = rut;
            }
            $('#hidRutFacturacion').val(rutFacturarA);
            $('#pfGiroInfo').text('');
            var html = '';
            ids.forEach(function (id) {
                html += '<input type="hidden" name="ids[]" value="' + id + '">';
            });
            $('#idsAFacturarContainer').html(html);

            $('#previewFactura, #previewFacturaError, #pfDiferencia').hide();
            $('#previewFacturaCargando').html('<i class="fa fa-spinner fa-spin"></i> Calculando detalle de la factura (la primera vez por propietario se consultan sus datos al SII, puede tardar hasta 20 segundos)...').show();
            $('#btnConfirmarFactura').prop('disabled', true).html('Emitir factura');
            $('#facturar').modal('show');

            $.ajax({
                url: "{{ route('dte.previsualizar') }}",
                method: 'POST',
                data: { _token: "{{ csrf_token() }}", ids: ids, rutFacturacion: rutFacturarA },
                dataType: 'json'
            }).done(function (p) {
                $('#pfRut').text(p.receptor.rut);
                $('#pfRazonSocial').text(p.receptor.razonSocial);
                $('#pfFacturaAOtro').toggle(!!p.receptor.facturaAOtro).text(p.receptor.facturaAOtro
                    ? 'Se factura a otra persona (' + (rutFacturarA ? 'elegida aquí' : '"Facturar a" del mandato') + '). Propietario: ' + p.receptor.propietario + '.'
                    : '');
                $('#pfGiro').text(p.receptor.giro);
                $('#pfOrigenGiro').text(origenesGiro[p.receptor.origenGiro] || '');
                $('#pfDireccion').text(p.receptor.direccion);
                $('#pfOrigenDireccion').text(origenesDireccion[p.receptor.origenDireccion] || '');
                $('#pfComuna').text(p.receptor.comuna);
                $('#pfDatosSii').text(p.datosSii && p.datosSii.consultado ? 'Datos del SII guardados el ' + p.datosSii.consultado + '.' : 'Sin datos del SII guardados.');
                if (p.avisoSii) {
                    $('#pfGiroInfo').attr('class', 'text-warning').text(p.avisoSii);
                }
                var $tbody = $('#pfLineas').empty();
                p.lineas.forEach(function (l) {
                    $('<tr>')
                        .append($('<td>').text(l.descripcion))
                        .append($('<td class="text-right">').text(formatoPesos(l.neto)))
                        .append($('<td class="text-right">').text(formatoPesos(l.comisionConIva)))
                        .appendTo($tbody);
                });
                $('#pfNeto').text(formatoPesos(p.neto));
                $('#pfIva').text(formatoPesos(p.iva));
                $('#pfTotal').text(formatoPesos(p.total));
                if (p.total !== p.comisionesConIva) {
                    $('#pfDiferencia').text('Diferencia de redondeo: comisiones ' + formatoPesos(p.comisionesConIva) + ' vs total factura ' + formatoPesos(p.total) + '.').show();
                }
                $('#previewFacturaCargando').hide();
                $('#previewFactura').show();
                $('#btnConfirmarFactura').prop('disabled', false);
            }).fail(function (xhr) {
                // El layout mezcla versiones de jQuery: no depender de xhr.responseJSON.
                var json = xhr.responseJSON;
                if (!json) {
                    try { json = JSON.parse(xhr.responseText); } catch (e) { json = null; }
                }
                var msg = (json && (json.error || json.message)) || ('No fue posible calcular el detalle de la factura (HTTP ' + xhr.status + ').');
                $('#previewFacturaCargando').hide();
                $('#previewFacturaError').text(msg).show();
            });
        }

        $(document).on('click', '.btn-facturar-fila', function (e) {
            e.preventDefault();
            abrirModalFacturar([parseInt($(this).data('id'))]);
        });

        $('#btnFacturarIndividual').click(function () {
            var checked = seleccionados();
            if (checked.length !== 1) {
                avisar('Debe seleccionar exactamente un registro para emitir una factura individual.');
                return;
            }
            abrirModalFacturar([parseInt(checked.val())]);
        });

        $('#btnFacturarAgrupada').click(function () {
            var checked = seleccionados();
            var maxLineas = {{ (int) config('dte.max_lineas_agrupada') }};
            if (checked.length < 2 || checked.length > maxLineas) {
                avisar('Debe seleccionar entre 2 y ' + maxLineas + ' registros para emitir una factura agrupada.');
                return;
            }
            var ruts = {};
            var ids = [];
            checked.each(function () {
                ruts[$(this).data('rut')] = true;
                ids.push(parseInt($(this).val()));
            });
            if (Object.keys(ruts).length > 1) {
                avisar('Todos los registros seleccionados deben facturarse al mismo RUT (propietario o \"Facturar a\" del mandato).');
                return;
            }
            abrirModalFacturar(ids);
        });
    });
</script>
@endsection
