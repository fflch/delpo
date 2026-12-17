<?php

namespace App\Models;

use App\Support\Texto;
use Illuminate\Database\Eloquent\Model;

class Obra extends Model
{
    protected $table = 'obras';

    protected $guarded = ['id'];

    protected $casts = ['texto_publico' => 'boolean'];

    public function autores()
    {
        return $this->belongsToMany(Autor::class, 'obra_autor')->withPivot('tipo', 'incerteza');
    }

    public function editoras()
    {
        return $this->belongsToMany(Editora::class, 'obra_editora');
    }

    public function contextos()
    {
        return $this->hasMany(Contexto::class)->orderBy('ordem');
    }

    public function moagens()
    {
        return $this->hasMany(Moagem::class)->orderByDesc('id');
    }

    public function dataExibida(): string
    {
        return Texto::data($this->data, $this->data_real);
    }

    public function ano(): ?int
    {
        return $this->data ? (int) substr($this->data, 0, 4) : null;
    }

    public function autoria(): string
    {
        return $this->autores->where('pivot.tipo', 'intelectual')->map(fn ($a) => $a->alcunha.($a->pivot->incerteza ? ' (?)' : ''))->implode('; ') ?: 'Autor não identificado';
    }

    /** Referência curta para citar a abonação. */
    public function referencia(): string
    {
        $p = [$this->autoria(), $this->titulo];
        if ($this->publicacao_titulo && $this->publicacao_titulo !== $this->titulo) {
            $p[] = 'em: '.$this->publicacao_titulo;
        }
        $p[] = $this->dataExibida();

        return implode('. ', array_map(fn ($x) => rtrim($x, '. '), $p)).'.';
    }

    /** O texto é aberto, salvo obras marcadas como reservadas (ex.: direitos autorais). */
    public function podeLer(?User $u): bool
    {
        return $this->texto_publico || ($u && $u->nivel() >= 2);
    }
}
