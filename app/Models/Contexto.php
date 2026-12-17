<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contexto extends Model
{
    protected $table = 'contextos';

    protected $guarded = ['id'];

    public $timestamps = false;

    public function obra()
    {
        return $this->belongsTo(Obra::class);
    }

    public function atestacoes()
    {
        return $this->hasMany(Atestacao::class);
    }
}
