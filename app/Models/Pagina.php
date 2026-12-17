<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Página institucional, em /sobre/{slug}. O menu "Sobre" é montado a partir daqui. */
class Pagina extends Model
{
    public const GRUPOS = ['sobre' => 'Sobre', 'pesquisa' => 'Pesquisa', 'memoria' => 'Memória'];

    protected $table = 'paginas';

    protected $guarded = ['id'];

    protected $casts = ['publicada' => 'boolean'];

    public function versoes()
    {
        return $this->hasMany(PaginaVersao::class)->latest('id');
    }

    /** Páginas publicadas, por grupo, na ordem do menu. */
    public static function menu()
    {
        $p = self::where('publicada', true)->orderBy('ordem')->orderBy('id')->get(['id', 'slug', 'titulo', 'grupo'])->groupBy('grupo');

        return collect(self::GRUPOS)->map(fn ($t, $g) => $p->get($g, collect()))->filter->isNotEmpty();
    }
}
