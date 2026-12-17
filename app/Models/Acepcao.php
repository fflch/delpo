<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Acepcao extends Model
{
    protected $table = 'acepcoes';

    protected $guarded = ['id'];

    protected $casts = ['provisorio' => 'boolean', 'remissao_certa' => 'boolean'];

    public function lema()
    {
        return $this->belongsTo(Lema::class);
    }

    public function principal()
    {
        return $this->belongsTo(Acepcao::class, 'principal_id');
    }

    public function secundarias()
    {
        return $this->hasMany(Acepcao::class, 'principal_id');
    }

    public function ultralemas()
    {
        return $this->belongsToMany(Ultralema::class, 'acepcao_ultralema');
    }

    public function elementos()
    {
        return $this->hasMany(Elemento::class)->orderBy('ordem');
    }

    public function revisoes()
    {
        return $this->hasMany(AcepcaoRevisao::class)->orderByDesc('id');
    }

    public function variantes()
    {
        return $this->hasMany(Variante::class)->orderBy('data_min');
    }

    public function flexoes()
    {
        return $this->hasMany(Flexao::class);
    }
}
