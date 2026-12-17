<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MoagemOcorrencia extends Model
{
    protected $table = 'moagem_ocorrencias';

    protected $guarded = ['id'];

    public $timestamps = false;

    public function contexto()
    {
        return $this->belongsTo(Contexto::class);
    }
}
