<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClasseSemantica extends Model
{
    protected $table = 'classes_semanticas';

    protected $guarded = ['id'];

    public $timestamps = false;
}
