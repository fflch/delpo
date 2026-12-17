<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Atestacao extends Model
{
    protected $table = 'atestacoes';

    protected $guarded = ['id'];

    public $timestamps = false;

    protected $casts = ['registrada_em' => 'datetime'];

    public function variante()
    {
        return $this->belongsTo(Variante::class);
    }

    public function hemilema()
    {
        return $this->belongsTo(Hemilema::class);
    }

    public function contexto()
    {
        return $this->belongsTo(Contexto::class);
    }

    public function obra()
    {
        return $this->belongsTo(Obra::class);
    }
}
