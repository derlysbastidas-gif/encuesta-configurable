<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Opcion extends Model
{
    protected $table = 'opciones';

    public $timestamps = false;

    protected $fillable = ['texto', 'sugerencia', 'orden'];

    /** @return BelongsTo<Pregunta, $this> */
    public function pregunta(): BelongsTo
    {
        return $this->belongsTo(Pregunta::class);
    }
}
