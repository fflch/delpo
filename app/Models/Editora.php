<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Editora extends Model
{
    protected $table = 'editoras';

    protected $guarded = ['id'];

    public $timestamps = false;

    public function cidade()
    {
        return $this->belongsTo(Cidade::class);
    }

    public function obras()
    {
        return $this->belongsToMany(Obra::class, 'obra_editora');
    }
}
