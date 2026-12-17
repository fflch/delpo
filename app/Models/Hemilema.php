<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Hemilema extends Model
{
    protected $table = 'hemilemas';

    protected $guarded = ['id'];

    public $timestamps = false;

    public function atestacoes()
    {
        return $this->hasMany(Atestacao::class);
    }
}
