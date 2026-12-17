<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lema extends Model
{
    protected $table = 'lemas';

    protected $guarded = ['id'];

    protected $casts = ['provisorio' => 'boolean', 'homonimo' => 'boolean'];

    public function acepcoes()
    {
        return $this->hasMany(Acepcao::class)->orderBy('ordem')->orderBy('id');
    }

    public function flexoes()
    {
        return $this->hasMany(Flexao::class)->orderBy('ordem');
    }

    public function variantes()
    {
        return $this->hasMany(Variante::class)->orderBy('data_min');
    }
}
