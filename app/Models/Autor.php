<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Autor extends Model
{
    protected $table = 'autores';

    protected $guarded = ['id'];

    public $timestamps = false;

    public function obras()
    {
        return $this->belongsToMany(Obra::class, 'obra_autor')->withPivot('tipo', 'incerteza');
    }

    public function cidade()
    {
        return $this->belongsTo(Cidade::class);
    }
}
