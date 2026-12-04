<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/** Datos tributarios de un RUT según el SII, guardados para no reconsultar. */
class DteContribuyente extends Model
{
    protected $table = 'dte_contribuyentes';

    protected $fillable = [
        'rut',
        'razonSocial',
        'inicioActividades',
        'giro',
        'actividades',
        'direccion',
        'comuna',
        'ciudad',
        'consultadoSituacion',
        'consultadoDireccion',
    ];

    protected $casts = [
        'inicioActividades' => 'boolean',
        'actividades' => 'array',
        'consultadoSituacion' => 'datetime',
        'consultadoDireccion' => 'datetime',
    ];
}
