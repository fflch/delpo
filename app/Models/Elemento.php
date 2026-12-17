<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Elemento extends Model
{
    protected $table = 'elementos';

    protected $guarded = ['id'];

    public $timestamps = false;

    public function acepcao()
    {
        return $this->belongsTo(Acepcao::class);
    }

    public function lema()
    {
        return $this->belongsTo(Lema::class);
    }
}
