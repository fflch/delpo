<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Moagem extends Model
{
    protected $table = 'moagens';

    protected $guarded = ['id'];

    protected $casts = ['legado' => 'boolean'];

    public function obra()
    {
        return $this->belongsTo(Obra::class);
    }

    public function itens()
    {
        return $this->hasMany(MoagemItem::class);
    }
}
