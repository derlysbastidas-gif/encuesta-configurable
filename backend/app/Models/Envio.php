<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Envio extends Model
{
    public $timestamps = false;

    protected $fillable = ['fecha_envio'];

    protected function casts(): array
    {
        return ['fecha_envio' => 'datetime'];
    }

    /** @return HasMany<Respuesta, $this> */
    public function respuestas(): HasMany
    {
        return $this->hasMany(Respuesta::class);
    }
}
