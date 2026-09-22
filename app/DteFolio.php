<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class DteFolio extends Model
{
    protected $table = 'dte_folios';

    protected $fillable = [
        'tipoDte',
        'folioDesde',
        'folioHasta',
        'folioSiguiente',
        'rutaArchivoCaf',
        'activo',
    ];

    public function foliosDisponibles()
    {
        return $this->folioHasta - $this->folioSiguiente + 1;
    }
}
