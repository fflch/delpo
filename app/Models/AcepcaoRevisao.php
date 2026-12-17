<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcepcaoRevisao extends Model
{
    protected $table = 'acepcao_revisoes';

    protected $guarded = ['id'];

    public $timestamps = false;

    protected $casts = ['created_at' => 'datetime'];
}
