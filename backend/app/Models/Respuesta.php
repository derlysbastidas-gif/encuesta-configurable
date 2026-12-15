<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Respuesta extends Model
{
    public $timestamps = false;

    protected $fillable = ['pregunta_id', 'texto_pregunta', 'valor'];

    /** @return BelongsTo<Envio, $this> */
    public function envio(): BelongsTo
    {
        return $this->belongsTo(Envio::class);
    }

    /** @return BelongsTo<Pregunta, $this> */
    public function pregunta(): BelongsTo
    {
        return $this->belongsTo(Pregunta::class);
    }
}
