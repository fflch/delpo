<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MoagemItem extends Model
{
    protected $table = 'moagem_itens';

    protected $guarded = ['id'];

    public $timestamps = false;

    protected $casts = ['pendente' => 'boolean'];

    public function moagem()
    {
        return $this->belongsTo(Moagem::class);
    }

    public function ocorrencias()
    {
        return $this->hasMany(MoagemOcorrencia::class);
    }
}
