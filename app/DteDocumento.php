<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class DteDocumento extends Model
{
    protected $table = 'dte_documentos';

    protected $fillable = [
        'tipoDte',
        'folio',
        'rutReceptor',
        'razonSocialReceptor',
        'giroReceptor',
        'montoNeto',
        'montoIva',
        'montoTotal',
        'trackIdSii',
        'estadoSii',
        'respuestaSiiGlosa',
        'xmlPath',
        'fechaEmision',
        'idUsuarioEmisor',
    ];
}
