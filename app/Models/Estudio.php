<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Estudio extends Model
{
    protected $table = 'estudios';

    protected $fillable = [
        'appointment_id',
        'nombre_estudio',
        'archivo_pdf',
        'archivo_original',
        'archivo_mime',
        'archivo_extension',
        'archivo_disk',
        'observaciones',
    ];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }
}
