<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaginaVersao extends Model
{
    protected $table = 'pagina_versoes';

    protected $guarded = ['id'];

    public const UPDATED_AT = null;
}
