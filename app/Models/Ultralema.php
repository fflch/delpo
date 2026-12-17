<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ultralema extends Model
{
    protected $table = 'ultralemas';

    protected $guarded = ['id'];

    protected $casts = ['remota' => 'boolean'];

    public function acepcoes()
    {
        return $this->belongsToMany(Acepcao::class, 'acepcao_ultralema');
    }

    public function origemRemota()
    {
        return $this->belongsTo(Ultralema::class, 'remota_id');
    }

    public function descendentes()
    {
        return $this->hasMany(Ultralema::class, 'remota_id');
    }
}
