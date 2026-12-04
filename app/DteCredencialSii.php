<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/** RUT + clave tributaria (encriptada) para el Portal MiPyme del SII. */
class DteCredencialSii extends Model
{
    protected $table = 'dte_credenciales_sii';

    protected $fillable = ['rut', 'claveEncriptada', 'activo'];

    protected $hidden = ['claveEncriptada'];

    public static function activa(): ?self
    {
        return static::where('activo', 1)->latest('id')->first();
    }

    public function clave(): string
    {
        return Crypt::decryptString($this->claveEncriptada);
    }
}
