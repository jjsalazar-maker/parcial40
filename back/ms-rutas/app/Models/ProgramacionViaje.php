<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramacionViaje extends Model
{
    protected $table = 'programaciones_viajes';
    public $timestamps = false;

    protected $fillable = [
        'conductor_id',
        'vehiculo_id',
        'ruta_id',
        'fecha_salida',
        'hora_salida',
        'fecha_estimada_llegada',
        'observaciones',
        'estado',
    ];

    protected $casts = [
        'id' => 'integer',
        'conductor_id' => 'integer',
        'vehiculo_id' => 'integer',
        'ruta_id' => 'integer',
    ];

    public function ruta(): BelongsTo
    {
        return $this->belongsTo(Ruta::class, 'ruta_id');
    }
}
