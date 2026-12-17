<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListaItem extends Model
{
    protected $table = 'lista_itens';

    protected $guarded = ['id'];

    public $timestamps = false;
}
