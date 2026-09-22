<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class DteCertificado extends Model
{
    protected $table = 'dte_certificados';

    protected $fillable = [
        'rutaArchivo',
        'passwordEncriptado',
        'fechaVencimiento',
        'activo',
    ];
}
