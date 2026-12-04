@extends('back-office.layouts.app')
@section('css')
<link rel="stylesheet" href="{{ url('css/dataTables.bootstrap.min.css') }}">
<style>
    .dataTables_length
    {
        float: left;
    }
    .paginate_button.previous
    {
        border: 1px solid black;
        padding: 6px;
        border-radius: 5px;
        background-color: #2a3042;
        color: white !important;
        font-weight: 500;
    }
    .paginate_button.next
    {
        border: 1px solid black;
        padding: 6px;
        border-radius: 5px;
        background-color: #2a3042;
        color: white !important;
        font-weight: 500;
    }
    .paginate_button
    {
        border: 1px solid black;
        padding: 6px;
        border-radius: 5px;
        background-color: #2a3042;
        color: white !important;
        font-weight: 500;
    }
    .pagination
    {
        float: right;
    }

    /* Estilos para motores Webkit y blink (Chrome, Safari, Opera... )*/

    .contenedor::-webkit-scrollbar {
        -webkit-appearance: none;
    }

    .contenedor::-webkit-scrollbar:vertical {
        width:10px;
    }

    .contenedor::-webkit-scrollbar-button:increment,.contenedor::-webkit-scrollbar-button {
        display: none;
    } 

    .contenedor::-webkit-scrollbar:horizontal {
        height: 10px;
    }

    .contenedor::-webkit-scrollbar-thumb {
        background-color: #556ee6;
        border-radius: 20px;
        border: 2px solid #f1f2f3;
    }

    .contenedor::-webkit-scrollbar-track {
        border-radius: 10px;  
    }
</style>
@endsection
@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <div class="page-title-box d-flex align-items-center justify-content-between">
                            <h4 class="mb-0 font-size-18">Liquidacion Inversionista</h4>
                            <div class="page-title-right">
                                <!--<ol class="breadcrumb m-0">
                                    <li class="breadcrumb-item"><a href="javascript: void(0);">Contactos</a></li>
                                    <li class="breadcrumb-item active">Lista de usuarios</li>
                                </ol>
                                <a href="/contratos/create" class="btn btn-info waves-effect waves-light" style="margin-right: 10px">
                                    <i class="bx bx-user-plus font-size-16 align-middle mr-2"></i> Crear Contrato de arriendo
                                </a>
                                <a href="/mandatos/export" class="btn btn-success waves-effect waves-light" style="margin-right: 10px">
                                    <i class="far fa-file-excel"></i> Descargar Excel
                                </a>-->
                            </div>
                            
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6">
                        <form method="GET" action="{{ route('buscarPagosMandatosMes') }}" >
                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label>Mes y año</label>
                                    <select name="filtro" id="filtro" class="form-control" required>
                                        <option value="">Mes/Año</option>
                                        @if($mes && $anio)
                                            @foreach ($filtro as $filtros)
                                            <option value="{{$filtros->month}}/{{$filtros->year}}" {{ ($filtros->month.$filtros->year == $mes.$anio ) ? 'selected' :'' }} >{{$filtros->month}} / {{$filtros->year}}</option>
                                            @endforeach
                                        @else
                                            @foreach ($filtro as $filtros)
                                            <option value="{{$filtros->month}}/{{$filtros->year}}" >{{$filtros->month}} / {{$filtros->year}}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                                <div class="form-group col-md-4">
                                    <label>Estado</label>
                                    <select name="tipo" class="form-control" required>
                                        @if($tipo)
                                        <option value="2" {{ ($tipo == 2 ) ? 'selected' :'' }} >No validados</option>
                                        <option value="1" {{ ($tipo == 1 ) ? 'selected' :'' }}>Validados/Liquidados</option>
                                        @else
                                        <option value="2">No validados</option>
                                        <option value="1">Validados/Liquidados</option>
                                        @endif
                                    </select>
                                </div>
                                <div class="form-group col-md-4">
                                    <label>&nbsp;</label>
                                    <center><button style="width: 100%;" type="submit" class="btn btn-block btn-primary btn-sm"><i class="fa fa-search"></i> Buscar</button></center>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="col-md-2">
                        <label>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</label>
                        <form method="POST" action="{{ route('excelEstadosPagosMandatos') }}" >
                        @csrf
                            <input type="hidden" name="anio" value="{{$anio}}">
                            <input type="hidden" name="mes" value="{{$mes}}">
                            <input type="hidden" name="tipo" value="{{$tipo}}">
                            <div class="form-group col-md-12">
                                <center><button style="width: 100%;" type="submit" class="btn btn-block btn-primary btn-sm"><i class="fa fa-file"></i> Descargar planilla</button></center>
                            </div>
                        </form>
                    </div>
                    <!--<div class="col-sm-4">
                        <form method="POST" action="#" >
                        @csrf
                            <input type="hidden" name="anio" value="{{$anio}}">
                            <input type="hidden" name="mes" value="{{$mes}}">
                            <div class="form-group col-md-12">
                            <center><button style="width: 100%;" type="submit" class="btn btn-block btn-primary btn-sm"><i class="fa fa-file"></i> Pagos no realizados Excel</button></center>
                            </div>
                        </form>
                    </div>-->
                    <div class="col-sm-2">
                    <!--
                        <input type="hidden" name="anio" value="{{$anio}}">
                        <input type="hidden" name="mes" value="{{$mes}}">
                        <div class="form-group col-md-12">-->
                        <label>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</label>
                        <center><button style="width: 100%;" data-toggle="modal" data-target="#validar" class="btn btn-block btn-success btn-sm"><i class="fa fa-check"></i> VALIDAR</button></center>
                    </div>
                    <div class="col-sm-2">
                        <label>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</label>
                        @if($mes)
                        <center><a href="{{ url('/comision/'.$mes.'/'.$anio) }}" ><button style="width: 100%;" class="btn btn-block btn-primary btn-sm"><i class="fa fa-link"></i> ACTUALIZAR</button></a></center>
                        @else
                        @php
                            $mes = date('m');
                            $anio = date('Y');
                        @endphp
                        <center><a href="{{ url('/comision/'.$mes.'/'.$anio) }}" ><button style="width: 100%;" class="btn btn-block btn-primary btn-sm"><i class="fa fa-redo-alt"></i> ACTUALIZAR</button></a></center>
                        @endif
                    </div>
                </div>
                @if($tipo == 1)
                <div class="row mt-2">
                    <div class="col-sm-3">
                        <button type="button" id="btnFacturarIndividual" style="width: 100%;" class="btn btn-block btn-info btn-sm"><i class="fa fa-file-invoice-dollar"></i> Emitir factura individual</button>
                    </div>
                    <div class="col-sm-3">
                        <button type="button" id="btnFacturarAgrupada" style="width: 100%;" class="btn btn-block btn-dark btn-sm"><i class="fa fa-layer-group"></i> Emitir factura agrupada</button>
                    </div>
                </div>
                @endif
                <div class="row">
                    <div class="col-lg-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive contenedor">
                                <table id="tabla-ingresos" class="table table-centered table-hover">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>ID</th>
                                                <th>Rut Propietario</th>
                                                <th>Propietario</th>
                                                <th>Rut Arrendatario</th>
                                                <th>Arrendatario</th>
                                                <th>Propiedad</th>
                                                <th>Monto A Pagar</th>
                                                <th>Cargos / Descuentos</th>
                                                <th>Garantia</th>
                                                <th>Monto Pagado</th>
                                                <th>Comision</th>
                                                <th>%</th>
                                                <th>Saldos a favor</th>
                                                <th>Comision de Corretaje</th>
                                                <!--<th>Seguro de arriendo</th>-->
                                                <!--<th>Deuda</th>-->
                                                <th>Monto A Liquidar Propietario</th>
                                                <th>Estado</th>
                                                <th>Fecha liquidado</th>
                                                <th>DTE</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        @php
                                            setlocale(LC_TIME, 'es_CL.UTF-8','es_CL.utf8','es_ES.UTF-8','es_ES');
                                        @endphp
                                        @if($estadosPagosMandatarios != null)
                                        @foreach ($estadosPagosMandatarios as $estadosDePagos)
                                            <tr>
                                            <td>
                                            @if($tipo == 2 && $estadosDePagos->nombreEstado == 'NO LIQUIDADO')
                                            <input type="checkbox" id="pagos[]" name="pagos[]" class="check" value="{{ $estadosDePagos->idEstadoPagoMandato }}" >
                                            @endif
                                            </td>
                                            <!--<td>{{ $estadosDePagos->idEstadoPagoMandato}}</td>-->
                                            <td>{{ $estadosDePagos->rutPropietario}}</td>
                                            <td>{{ $estadosDePagos->nombrePropietario}} {{$estadosDePagos->apellidoPropietario}}</td>
                                            <td>{{ $estadosDePagos->rutArrendatario}}</td>
                                            <td>{{ $estadosDePagos->nombreArrendatario}} {{$estadosDePagos->apellidoArrendatario}}</td>
                                            <td>{{ $estadosDePagos->direccion }} {{ $estadosDePagos->numero }} - {{ $estadosDePagos->block}}</td>
                                            <td>${{ number_format($estadosDePagos->montoAPagar, 0, '', '.')}}</td>
                                            <td>${{ number_format($estadosDePagos->cargosAbonos, 0, '', '.')}}</td>
                                            <td>${{ number_format($estadosDePagos->garantia, 0, '', '.')}}</td>
                                            <td>@if($estadosDePagos->tieneTraspasoSaldo == 1) <strong style="color: red">*</strong> @endif${{ number_format($estadosDePagos->montoPagado, 0, '', '.')}}</td>
                                            <td>@if($estadosDePagos->montoComision < 0) 0 @else ${{ number_format($estadosDePagos->montoComision, 0, '', '.')}} @endif</td>
                                            <td>{{ $estadosDePagos->comisionAdministracion }}</td>
                                            <td>${{ number_format($estadosDePagos->saldoArrastre, 0, '', '.')}}</td>
                                            <td>${{ number_format($estadosDePagos->comisionCorretaje, 0, '', '.')}}</td>
                                            <!--<td>${{ number_format($estadosDePagos->valorSeguroArriendo, 0, '', '.')}}</td>-->
                                            <!--<td>{{ number_format($estadosDePagos->montoDeuda, 0, '', '.')}}</td>-->
                                            <td>{{ number_format($estadosDePagos->montoALiquidarPropietario, 0, '', '.')}}</td>
                                            <td>{{ $estadosDePagos->nombreEstado }}</td>
                                            <td>{{ $estadosDePagos->fechaLiquidado}}</td>
                                            <td class="text-center">
                                            @if($estadosDePagos->idDteDocumento)
                                                <a href="{{ route('dte.descargarXml', $estadosDePagos->idDteDocumento) }}"><span class="badge badge-success">Facturado</span></a>
                                            @elseif($tipo == 1 && $estadosDePagos->nombreEstado == 'VALIDADO' && $estadosDePagos->montoComision > 0)
                                                <input type="checkbox" name="facturar[]" class="check-facturar" value="{{ $estadosDePagos->idEstadoPagoMandato }}" data-rut="{{ $estadosDePagos->rutPropietario }}">
                                            @endif
                                            </td>
                                            <td>
                                            @if($estadosDePagos->nombreEstado == "NO LIQUIDADO" )
                                            <div class="dropdown" style="text-align: right;">
                                            <button class="btn btn-primary btn-sm dropdown-toggle" type="button" id="dropdownMenuButton" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                Seleccione Acción
                                            </button>
                                                <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                                                
                                                <a class="dropdown-item"  data-toggle="modal" data-target="#exampleModalMandatario-{{ $estadosDePagos->idEstadoPagoMandato }}" href="#"><i class="fa fa-edit"></i> Editar</a>
                                                @if($estadosDePagos->seguroDeArriendo == 1 && ($estadosDePagos->montoPagado < $estadosDePagos->montoAPagar || $estadosDePagos->mesSeguroArriendo))
                                                <a class="dropdown-item btn-mes-seguro" href="#" data-toggle="modal" data-target="#modalMesSeguro" data-accion="imprimir" data-url="/mandatos/imprimir-estado-pago-inversionista/{{$estadosDePagos->idEstadoPagoMandato}}" data-mes="{{ $estadosDePagos->mesSeguroArriendo ?? ($sugerenciaMesSeguro[$estadosDePagos->idEstadoPagoMandato] ?? 0) }}" data-sugerido="{{ $sugerenciaMesSeguro[$estadosDePagos->idEstadoPagoMandato] ?? 0 }}" data-propiedad="{{ $estadosDePagos->direccion }} {{ $estadosDePagos->numero }} {{ $estadosDePagos->block }}"><i class="fa fa-print"></i> Imprimir Comprobante A Inversionista</a>
                                                @else
                                                <a class="dropdown-item" href="/mandatos/imprimir-estado-pago-inversionista/{{$estadosDePagos->idEstadoPagoMandato}}"><i class="fa fa-print"></i> Imprimir Comprobante A Inversionista</a>
                                                @endif
                                                <!--<a class="dropdown-item" href="descuentos/{{$estadosDePagos->idEstadoPago}}"><i class="fa fa-arrow-down"></i> Descuentos</a>-->
                                                <a class="dropdown-item"  data-toggle="modal" data-target="#exampleModalCenterEliminar-{{ $estadosDePagos->idEstadoPagoMandato }}" href="#"><i class="fa fa-trash"></i> Eliminar</a>
                                                @if($estadosDePagos->seguroDeArriendo == 1 && ($estadosDePagos->montoPagado < $estadosDePagos->montoAPagar || $estadosDePagos->mesSeguroArriendo))
                                                <a class="dropdown-item btn-mes-seguro" href="#" data-toggle="modal" data-target="#modalMesSeguro" data-accion="enviar" data-url="/mandatos/enviar-comprobante-inversionista/{{$estadosDePagos->idEstadoPagoMandato}}" data-mes="{{ $estadosDePagos->mesSeguroArriendo ?? ($sugerenciaMesSeguro[$estadosDePagos->idEstadoPagoMandato] ?? 0) }}" data-sugerido="{{ $sugerenciaMesSeguro[$estadosDePagos->idEstadoPagoMandato] ?? 0 }}" data-propiedad="{{ $estadosDePagos->direccion }} {{ $estadosDePagos->numero }} {{ $estadosDePagos->block }}"><i class="fa fa-envelope"></i> Enviar Comprobante A Inversionista</a>
                                                @else
                                                <a class="dropdown-item" href="/mandatos/enviar-comprobante-inversionista/{{$estadosDePagos->idEstadoPagoMandato}}"><i class="fa fa-envelope"></i> Enviar Comprobante A Inversionista</a>
                                                @endif
                                                <a class="dropdown-item"  data-toggle="modal" data-target="#exampleModalCargoDescuento-{{ $estadosDePagos->idEstadoPagoMandato }}" href="#"><i class="fa fa-money"></i> Cargo/Descuento</a>
                                                </div>
                                            </div>
                                            @else
                                            <div class="dropdown" style="text-align: right;">
                                            <button class="btn btn-primary btn-sm dropdown-toggle" type="button" id="dropdownMenuButton" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                Seleccione Acción
                                            </button>
                                                <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                                                @if($estadosDePagos->seguroDeArriendo == 1 && ($estadosDePagos->montoPagado < $estadosDePagos->montoAPagar || $estadosDePagos->mesSeguroArriendo))
                                                <a class="dropdown-item btn-mes-seguro" href="#" data-toggle="modal" data-target="#modalMesSeguro" data-accion="imprimir" data-url="/mandatos/imprimir-estado-pago-inversionista/{{$estadosDePagos->idEstadoPagoMandato}}" data-mes="{{ $estadosDePagos->mesSeguroArriendo ?? ($sugerenciaMesSeguro[$estadosDePagos->idEstadoPagoMandato] ?? 0) }}" data-sugerido="{{ $sugerenciaMesSeguro[$estadosDePagos->idEstadoPagoMandato] ?? 0 }}" data-propiedad="{{ $estadosDePagos->direccion }} {{ $estadosDePagos->numero }} {{ $estadosDePagos->block }}"><i class="fa fa-print"></i> Imprimir Comprobante A Inversionista</a>
                                                @else
                                                <a class="dropdown-item" href="/mandatos/imprimir-estado-pago-inversionista/{{$estadosDePagos->idEstadoPagoMandato}}"><i class="fa fa-print"></i> Imprimir Comprobante A Inversionista</a>
                                                @endif
                                                @if($estadosDePagos->idDteDocumento)
                                                <a class="dropdown-item" href="{{ route('dte.descargarXml', $estadosDePagos->idDteDocumento) }}"><i class="fa fa-file-code"></i> Descargar XML DTE</a>
                                                <form method="POST" action="{{ route('dte.consultarEstado', $estadosDePagos->idDteDocumento) }}" style="display:inline">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item"><i class="fa fa-sync"></i> Consultar estado SII</button>
                                                </form>
                                                @elseif($estadosDePagos->nombreEstado == 'VALIDADO' && $estadosDePagos->montoComision > 0)
                                                <form method="POST" action="{{ route('dte.emitir') }}" style="display:inline" onsubmit="return confirm('¿Emitir factura por la comisión de este registro?');">
                                                    @csrf
                                                    <input type="hidden" name="ids[]" value="{{ $estadosDePagos->idEstadoPagoMandato }}">
                                                    <button type="submit" class="dropdown-item"><i class="fa fa-file-invoice-dollar"></i> Emitir factura</button>
                                                </form>
                                                @endif
                                                </div>
                                            </div>
                                            @endif
                                            </td>
                                            </tr>
                                        @endforeach
                                        @else
                                        @endif    
                                        </tbody>
                                    </table>
                                </div>
                                <div style="text-align:center">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div> <!-- container-fluid -->
        </div>
        @if($estadosPagosMandatarios)
            @foreach ($estadosPagosMandatarios as $estadoPagoModal)    
            <div class="modal fade" id="exampleModalMandatario-{{$estadoPagoModal->idEstadoPagoMandato}}" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalLongTitle">Editar estado de pago mandato</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form method="POST" action="{{ route('editarEstadoPagoMandato') }}" >
                        @csrf
                            <div class="row">
                                <div class="form-group col-lg-4 col-md-4 col-sm-4">
                                    <label>Monto A Pagar</label>
                                </div>
                                <div class="form-group col-lg-8 col-md-8 col-sm-8">
                                    <input type="text" class="form-control" name="montoAPagar" value="{{$estadoPagoModal->montoAPagar}}">
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-lg-4 col-md-4 col-sm-4">
                                    <label>Cargos Abonos</label>
                                </div>
                                <div class="form-group col-lg-8 col-md-8 col-sm-8">
                                    <input type="text" class="form-control" name="cargosAbonos" value="{{$estadoPagoModal->cargosAbonos}}">
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-lg-4 col-md-4 col-sm-4">
                                    <label>Monto pagado</label>
                                </div>
                                <div class="form-group col-lg-8 col-md-8 col-sm-8">
                                    <input type="text" class="form-control" name="montoPagado" value="{{$estadoPagoModal->montoPagado}}">
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-lg-4 col-md-4 col-sm-4">
                                    <label>Garantia</label>
                                </div>
                                <div class="form-group col-lg-8 col-md-8 col-sm-8">
                                    <input type="text" class="form-control" name="garantia" value="{{$estadoPagoModal->garantia}}">
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-lg-4 col-md-4 col-sm-4">
                                    <label>Monto Comision</label>
                                </div>
                                <div class="form-group col-lg-8 col-md-8 col-sm-8">
                                    <input type="text" class="form-control" name="montoComision" value="{{$estadoPagoModal->montoComision}}">
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-lg-4 col-md-4 col-sm-4">
                                    <label>Comision Corretaje</label>
                                </div>
                                <div class="form-group col-lg-8 col-md-8 col-sm-8">
                                    <input type="text" class="form-control" name="comisionCorretaje" value="{{$estadoPagoModal->comisionCorretaje}}">
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-lg-4 col-md-4 col-sm-4">
                                    <label>Monto A Liquidar</label>
                                </div>
                                <div class="form-group col-lg-8 col-md-8 col-sm-8">
                                    <input type="text" class="form-control" name="montoALiquidarPropietario" value="{{$estadoPagoModal->montoALiquidarPropietario}}">
                                </div>
                            </div>
                            @if($estadoPagoModal->idEstado == 68)
                            @else
                            <div class="row">
                                <div class="form-group col-lg-4 col-md-4 col-sm-4">
                                    <label>Fecha Liquidado</label>
                                </div>
                                <div class="form-group col-lg-8 col-md-8 col-sm-8">
                                    <input type="text" class="form-control" name="fechaLiquidado" value="<?php echo date('Y-m-d', strtotime($estadoPagoModal->fechaLiquidado)); ?>">
                                </div>
                            </div>
                            @endif
                            <div class="row">
                                <div class="form-group col-lg-4 col-md-4 col-sm-4">
                                    <label>Estado</label>
                                </div>
                                <div class="form-group col-lg-8 col-md-8 col-sm-8">
                                @if( !isset($estadoPagoModal->idEstado))
                                <select name="idEstado" class="form-control">
                                    @foreach ($estados as $estado)
                                    <option value="{{ $estado->idEstado }}">{{ $estado->nombreEstado}}</option>
                                    @endforeach
                                </select>
                                @else
                                <select name="idEstado" class="form-control">
                                    @foreach ($estados as $estado)
                                    <option value="{{ $estado->idEstado }}" {{ ($estadoPagoModal->idEstado == $estado->idEstado ) ? 'selected' :'' }}>{{ $estado->nombreEstado}}</option>
                                    @endforeach
                                </select>
                                @endif
                                </div>
                            </div>
                    </div>
                    <div class="modal-footer">
                        <input type="hidden" name="idEstadoPago" id="idEstadoPago" value="{{ Crypt::encrypt($estadoPagoModal->idEstadoPagoMandato) }}" >
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                        <button type="submit" class="btn btn-success">Guardar</button>
                        </form>
                    </div>
                    </div>
                </div>
            </div>
            @endforeach
        @endif
        @if($estadosPagosMandatarios)
            @foreach ($estadosPagosMandatarios as $estadosPagosMandatariosEliminar)    
            <div class="modal fade" id="exampleModalCenterEliminar-{{$estadosPagosMandatariosEliminar->idEstadoPagoMandato}}" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalLongTitle">Eliminar Mandato</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        ¿Esta seguro que desea eliminar el estado de pago?
                    </div>
                    <div class="modal-footer">
                        <form method="POST" action="{{action('MandatoAdministracionController@eliminarPagoMandato', $estadosPagosMandatariosEliminar->idEstadoPagoMandato)}}" >
                        @csrf
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                        <button type="submit" class="btn btn-danger">Eliminar</button>
                        </form>
                    </div>
                    </div>
                </div>
            </div>
            @endforeach
        @endif
        @if($estadosPagosMandatarios)
            @foreach ($estadosPagosMandatarios as $estadoPagoModalCargo)
            <div class="modal fade" id="exampleModalCargoDescuento-{{$estadoPagoModalCargo->idEstadoPagoMandato}}" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                    <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalLongTitle">Cargo/Descuento</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        @if($cargosPropietario->has($estadoPagoModalCargo->idEstadoPago) || $descuentosPropietario->has($estadoPagoModalCargo->idEstadoPago))
                        <div class="table-responsive mb-3">
                            <table class="table table-sm table-bordered">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Tipo</th>
                                        <th>Nombre</th>
                                        <th>Corresponde A</th>
                                        <th>Monto</th>
                                        <th>Descripcion</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($cargosPropietario->get($estadoPagoModalCargo->idEstadoPago, collect()) as $cargo)
                                    <tr id="cargoView-{{$cargo->idCargo}}">
                                        <td><span class="badge badge-soft-primary">Cargo</span></td>
                                        <td>{{ $cargo->nombreCargo }}</td>
                                        <td>
                                            @if($cargo->correspondeA == 1)
                                            <span class="badge badge-soft-secondary">Propietario</span>
                                            @elseif($cargo->correspondeA == 3)
                                            <span class="badge badge-soft-infoNone">Ambos</span>
                                            @else
                                            <span class="badge badge-pill badge-dark">Arrendatario</span>
                                            @endif
                                        </td>
                                        <td>${{ number_format($cargo->montoCargo, 0, '', '.') }}</td>
                                        <td>{{ $cargo->descripcionCargo }}</td>
                                        <td class="text-nowrap">
                                            <button type="button" class="btn btn-sm btn-warning" onclick="toggleEditRow('cargoView-{{$cargo->idCargo}}','cargoEdit-{{$cargo->idCargo}}')"><i class="fa fa-edit"></i></button>
                                            <form style="display:inline" method="POST" action="{{ route('destroyCargoDescuentoPropietario') }}" onsubmit="return confirm('¿Esta seguro que desea eliminar este cargo?');">
                                                @csrf
                                                <input type="hidden" name="id" value="{{ $cargo->idCargo }}">
                                                <input type="hidden" name="tipo" value="1">
                                                <input type="hidden" name="idEstadoPago" value="{{ $cargo->idEstadoPago }}">
                                                <button type="submit" class="btn btn-sm btn-danger"><i class="fa fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                    <tr id="cargoEdit-{{$cargo->idCargo}}" style="display:none">
                                        <td colspan="6">
                                            <form method="POST" action="{{ route('updateCargoDescuentoPropietario') }}">
                                                @csrf
                                                <input type="hidden" name="id" value="{{ $cargo->idCargo }}">
                                                <input type="hidden" name="tipo" value="1">
                                                <div class="row">
                                                    <div class="col-3">
                                                        <label>Nombre</label>
                                                        <input type="text" name="nombre" class="form-control" value="{{ $cargo->nombreCargo }}" required>
                                                    </div>
                                                    <div class="col-3">
                                                        <label>Corresponde A</label>
                                                        <select name="correspondeA" class="form-control" required>
                                                            <option value="1" {{ $cargo->correspondeA == 1 ? 'selected' : '' }}>Propietario</option>
                                                            <option value="2" {{ $cargo->correspondeA == 2 ? 'selected' : '' }}>Arrendatario</option>
                                                            <option value="3" {{ $cargo->correspondeA == 3 ? 'selected' : '' }}>Ambos</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-2">
                                                        <label>Monto</label>
                                                        <input type="number" name="monto" class="form-control" value="{{ $cargo->montoCargo }}" required>
                                                    </div>
                                                    <div class="col-4">
                                                        <label>Descripcion</label>
                                                        <input type="text" name="descripcion" class="form-control" value="{{ $cargo->descripcionCargo }}">
                                                    </div>
                                                </div>
                                                <div class="row mt-2">
                                                    <div class="col-12 text-right">
                                                        <button type="button" class="btn btn-sm btn-secondary" onclick="toggleEditRow('cargoEdit-{{$cargo->idCargo}}','cargoView-{{$cargo->idCargo}}')">Cancelar</button>
                                                        <button type="submit" class="btn btn-sm btn-success">Guardar</button>
                                                    </div>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                    @endforeach
                                    @foreach($descuentosPropietario->get($estadoPagoModalCargo->idEstadoPago, collect()) as $descuento)
                                    <tr id="descuentoView-{{$descuento->idDescuento}}">
                                        <td><span class="badge badge-soft-danger">Descuento</span></td>
                                        <td>{{ $descuento->nombreDescuento }}</td>
                                        <td>
                                            @if($descuento->correspondeADescuentos == 1)
                                            <span class="badge badge-soft-secondary">Propietario</span>
                                            @elseif($descuento->correspondeADescuentos == 3)
                                            <span class="badge badge-soft-infoNone">Ambos</span>
                                            @else
                                            <span class="badge badge-pill badge-dark">Arrendatario</span>
                                            @endif
                                        </td>
                                        <td>${{ number_format($descuento->montoDescuento, 0, '', '.') }}</td>
                                        <td>{{ $descuento->descripcionDescuento }}</td>
                                        <td class="text-nowrap">
                                            <button type="button" class="btn btn-sm btn-warning" onclick="toggleEditRow('descuentoView-{{$descuento->idDescuento}}','descuentoEdit-{{$descuento->idDescuento}}')"><i class="fa fa-edit"></i></button>
                                            <form style="display:inline" method="POST" action="{{ route('destroyCargoDescuentoPropietario') }}" onsubmit="return confirm('¿Esta seguro que desea eliminar este descuento?');">
                                                @csrf
                                                <input type="hidden" name="id" value="{{ $descuento->idDescuento }}">
                                                <input type="hidden" name="tipo" value="2">
                                                <input type="hidden" name="idEstadoPago" value="{{ $descuento->idEstadoPago }}">
                                                <button type="submit" class="btn btn-sm btn-danger"><i class="fa fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                    <tr id="descuentoEdit-{{$descuento->idDescuento}}" style="display:none">
                                        <td colspan="6">
                                            <form method="POST" action="{{ route('updateCargoDescuentoPropietario') }}">
                                                @csrf
                                                <input type="hidden" name="id" value="{{ $descuento->idDescuento }}">
                                                <input type="hidden" name="tipo" value="2">
                                                <div class="row">
                                                    <div class="col-3">
                                                        <label>Nombre</label>
                                                        <input type="text" name="nombre" class="form-control" value="{{ $descuento->nombreDescuento }}" required>
                                                    </div>
                                                    <div class="col-3">
                                                        <label>Corresponde A</label>
                                                        <select name="correspondeA" class="form-control" required>
                                                            <option value="1" {{ $descuento->correspondeADescuentos == 1 ? 'selected' : '' }}>Propietario</option>
                                                            <option value="2" {{ $descuento->correspondeADescuentos == 2 ? 'selected' : '' }}>Arrendatario</option>
                                                            <option value="3" {{ $descuento->correspondeADescuentos == 3 ? 'selected' : '' }}>Ambos</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-2">
                                                        <label>Monto</label>
                                                        <input type="number" name="monto" class="form-control" value="{{ $descuento->montoDescuento }}" required>
                                                    </div>
                                                    <div class="col-4">
                                                        <label>Descripcion</label>
                                                        <input type="text" name="descripcion" class="form-control" value="{{ $descuento->descripcionDescuento }}">
                                                    </div>
                                                </div>
                                                <div class="row mt-2">
                                                    <div class="col-12 text-right">
                                                        <button type="button" class="btn btn-sm btn-secondary" onclick="toggleEditRow('descuentoEdit-{{$descuento->idDescuento}}','descuentoView-{{$descuento->idDescuento}}')">Cancelar</button>
                                                        <button type="submit" class="btn btn-sm btn-success">Guardar</button>
                                                    </div>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <hr>
                        @endif
                        <h6>Agregar Cargo/Descuento</h6>
                        <form method="POST" action="{{ route('createCargoDescuentoPropietario') }}" >
                        @csrf
                        <div class="row">
                            <div class="col-12">
                                <label>Tipo</label>
                                <select name="tipo" class="form-control" required>
                                    <option value="">Seleccione</option>
                                    <option value="1">Cargo</option>
                                    <option value="2">Descuento</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <label>Nombre Cargo o Descuento</label>
                                <input type="text" name="nombre" class="form-control" required >
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <label>Monto</label>
                                <input type="number" name="monto" class="form-control" required >
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <label>Descripcion</label>
                                <textarea class="form-control" id="descripcion" name="descripcion" rows="2" placeholder="Descripcion"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <input type="hidden" name="idEstadoPago" id="idEstadoPago" value="{{ Crypt::encrypt($estadoPagoModalCargo->idEstadoPagoMandato) }}" >
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                        <button type="submit" class="btn btn-success">Guardar</button>
                        </form>
                    </div>
                    </div>
                </div>
            </div>
            @endforeach
        @endif
        {{-- Modal: elegir a qué mes del seguro de arriendo corresponde la liquidación --}}
        <div class="modal fade" id="modalMesSeguro" tabindex="-1" role="dialog" aria-labelledby="modalMesSeguroTitulo" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                <form method="GET" id="formMesSeguro" action="#">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalMesSeguroTitulo">Seguro de arriendo</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2"><strong id="mesSeguroPropiedad"></strong></p>
                        <div class="form-group mb-2">
                            <label for="mesSeguroSelect">¿Esta liquidación usa el seguro de arriendo?</label>
                            <select class="form-control" name="mesSeguro" id="mesSeguroSelect">
                                <option value="0">No usa seguro de arriendo</option>
                                <option value="1">Sí, mes 1 de seguro</option>
                                <option value="2">Sí, mes 2 de seguro</option>
                                <option value="3">Sí, mes 3 de seguro</option>
                            </select>
                        </div>
                        <small class="text-muted" id="mesSeguroSugerencia"></small>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                        <button type="submit" class="btn btn-primary" id="mesSeguroBoton">Continuar</button>
                    </div>
                </form>
                </div>
            </div>
        </div>
        <div class="modal fade" id="validar" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalLongTitle">VALIDAR PAGOS</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <strong style="color: red">*Al validar la informacion, se marcaran como pagos validados.</strong>
                    </div>
                    <div class="modal-footer">
                        <form method="POST" action="{{ url('/mandatos/validarPagosMandatos') }}" >
                        @csrf
                            <input type="hidden" name="pagosAenviar" id="pagosAenviar" >
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                            <button type="submit" class="btn btn-success">VALIDAR</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal fade" id="facturar" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="facturarModalTitle">Emitir factura</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body" id="facturarModalBody">
                        <strong style="color: red">*Se emitirá un DTE real por la comisión seleccionada. Esta acción no se puede deshacer.</strong>
                    </div>
                    <div class="modal-footer">
                        <form method="POST" action="{{ route('dte.emitir') }}" id="formFacturar">
                        @csrf
                            <div id="idsAFacturarContainer"></div>
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                            <button type="submit" class="btn btn-success">Emitir factura</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <!-- End Page-content -->
        <footer class="footer">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-6">
                        <script>document.write(new Date().getFullYear())</script> © Propitech.
                    </div>
                    <div class="col-sm-6">
                        <!--<div class="text-sm-right d-none d-sm-block">
                            Design & Develop by Themesbrand
                        </div>-->
                    </div>
                </div>
            </div>
        </footer>
    </div>
    <!-- end main content-->
@endsection
@section('script')
<script src="{{ url('js/jquery.dataTables.min.js') }}"></script>
<script src="{{ url('js/dataTables.bootstrap.min.js') }}"></script>
<script>
    window.toggleEditRow = function(hideId, showId) {
        document.getElementById(hideId).style.display = 'none';
        document.getElementById(showId).style.display = '';
    };
	$(document).ready( function () {
		$('#tabla-ingresos').DataTable( {
			"order": [[ 0, "desc" ]]
		});
        /*$(".check").on('click', function(event){
            console.log(event.target.value);
        });*/
        $(document).on('click', '.btn-mes-seguro', function () {
            var $a = $(this);
            var sugerido = parseInt($a.data('sugerido'), 10) || 0;
            $('#formMesSeguro').attr('action', $a.data('url'));
            $('#mesSeguroSelect').val(String(parseInt($a.data('mes'), 10) || 0));
            $('#mesSeguroPropiedad').text($a.data('propiedad'));
            $('#mesSeguroSugerencia').text(sugerido > 0
                ? 'Sugerencia: mes ' + sugerido + ' (meses seguidos con pago incompleto del arrendatario).'
                : 'Sin meses impagos recientes detectados.');
            $('#mesSeguroBoton').html($a.data('accion') === 'enviar'
                ? '<i class="fa fa-envelope"></i> Enviar comprobante'
                : '<i class="fa fa-print"></i> Imprimir comprobante');
        });
        $('#formMesSeguro').on('submit', function () {
            setTimeout(function () { $('#modalMesSeguro').modal('hide'); }, 300);
        });
        $("#validar").click(function(event){
            var checked = []
            $("input[name='pagos[]']:checked").each(function ()
            {
                checked.push(parseInt($(this).val()));
            });
            $('#pagosAenviar').val(checked);
        });

        function abrirModalFacturar(ids) {
            var html = '';
            ids.forEach(function (id) {
                html += '<input type="hidden" name="ids[]" value="' + id + '">';
            });
            $('#idsAFacturarContainer').html(html);
            $('#facturar').modal('show');
        }

        $('#btnFacturarIndividual').click(function () {
            var checked = $("input[name='facturar[]']:checked");
            if (checked.length !== 1) {
                toastr.error('Debe seleccionar exactamente un registro para emitir una factura individual.');
                return;
            }
            abrirModalFacturar([parseInt(checked.val())]);
        });

        $('#btnFacturarAgrupada').click(function () {
            var checked = $("input[name='facturar[]']:checked");
            if (checked.length < 2 || checked.length > 10) {
                toastr.error('Debe seleccionar entre 2 y 10 registros para emitir una factura agrupada.');
                return;
            }
            var ruts = {};
            var ids = [];
            checked.each(function () {
                ruts[$(this).data('rut')] = true;
                ids.push(parseInt($(this).val()));
            });
            if (Object.keys(ruts).length > 1) {
                toastr.error('Todos los registros seleccionados deben ser del mismo propietario (RUT).');
                return;
            }
            abrirModalFacturar(ids);
        });
	});
</script>
@endsection
        