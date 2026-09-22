@extends('back-office.layouts.app')
@section('css')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
@endsection
@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">

                <div class="row">
                    <div class="col-12">
                        <div class="page-title-box d-flex align-items-center justify-content-between">
                            <h4 class="mb-0 font-size-18">Configuración de facturación electrónica (DTE)</h4>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Certificado digital</h5>
                                @if($certificadoActivo)
                                    <p>
                                        Vigente
                                        @if($certificadoActivo->fechaVencimiento)
                                            hasta <strong>{{ $certificadoActivo->fechaVencimiento }}</strong>
                                        @endif
                                        <br>
                                        <small class="text-muted">Cargado el {{ $certificadoActivo->created_at }}</small>
                                    </p>
                                @else
                                    <p class="text-danger">No hay certificado cargado.</p>
                                @endif

                                <form action="{{ route('dte.configuracion.certificado') }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    <div class="form-group">
                                        <label>Archivo del certificado (.pfx / .p12)</label>
                                        <input type="file" name="certificado" class="form-control" accept=".pfx,.p12" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Contraseña del certificado</label>
                                        <input type="password" name="password" class="form-control" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary">
                                        {{ $certificadoActivo ? 'Reemplazar certificado' : 'Cargar certificado' }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Folios (CAF) por tipo de documento</h5>
                                @if($foliosActivos->count())
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Tipo DTE</th>
                                                <th>Rango</th>
                                                <th>Siguiente</th>
                                                <th>Disponibles</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($foliosActivos as $folio)
                                            <tr class="{{ $folio->foliosDisponibles() <= 5 ? 'table-warning' : '' }}">
                                                <td>{{ $folio->tipoDte }}</td>
                                                <td>{{ $folio->folioDesde }} - {{ $folio->folioHasta }}</td>
                                                <td>{{ $folio->folioSiguiente }}</td>
                                                <td>{{ $folio->foliosDisponibles() }}</td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @else
                                    <p class="text-danger">No hay folios (CAF) cargados.</p>
                                @endif

                                <form action="{{ route('dte.configuracion.caf') }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    <div class="form-group">
                                        <label>Archivo CAF (XML descargado desde sii.cl)</label>
                                        <input type="file" name="caf" class="form-control" accept=".xml" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Cargar CAF</button>
                                </form>
                            </div>
                        </div>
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
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
@endsection
