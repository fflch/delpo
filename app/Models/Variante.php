<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Variante extends Model
{
    protected $table = 'variantes';

    protected $guarded = ['id'];

    public function lema()
    {
        return $this->belongsTo(Lema::class);
    }

    public function acepcao()
    {
        return $this->belongsTo(Acepcao::class);
    }

    public function flexao()
    {
        return $this->belongsTo(Flexao::class);
    }

    public function atestacoes()
    {
        return $this->hasMany(Atestacao::class)->orderBy('data')->orderBy('id');
    }
}
