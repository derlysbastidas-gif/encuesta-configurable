<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pregunta extends Model
{
    public const MAX_TEXTO = 500;

    public $timestamps = false;

    protected $fillable = ['texto', 'activa', 'obligatoria'];

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
            'obligatoria' => 'boolean',
        ];
    }

    /** @return HasMany<Opcion, $this> */
    public function opciones(): HasMany
    {
        return $this->hasMany(Opcion::class)->orderBy('orden');
    }
}
