<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Flexao extends Model
{
    protected $table = 'flexoes';

    protected $guarded = ['id'];

    public function lema()
    {
        return $this->belongsTo(Lema::class);
    }

    public function acepcao()
    {
        return $this->belongsTo(Acepcao::class);
    }

    public function variantes()
    {
        return $this->hasMany(Variante::class);
    }
}
