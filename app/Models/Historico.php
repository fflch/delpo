<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Historico extends Model
{
    public const ACOES = ['inseriu' => 'Inseriu', 'alterou' => 'Alterou', 'apagou' => 'Apagou'];

    public const TIPOS = ['lema' => 'Lema', 'acepcao' => 'Acepção', 'flexao' => 'Flexão', 'variante' => 'Forma do texto', 'atestacao' => 'Datação', 'hemilema' => 'Abreviatura', 'ultralema' => 'Origem',
        'obra' => 'Obra', 'contexto' => 'Trecho', 'autor' => 'Autor', 'editora' => 'Editora', 'moagem' => 'Moagem', 'moagem_item' => 'Item de moagem', 'classe_semantica' => 'Classe semântica', 'genero' => 'Gênero textual',
        'lista_item' => 'Lista do Moedor', 'pagina' => 'Página do site', 'usuario' => 'Usuário'];

    public const UPDATED_AT = null;

    protected $table = 'historico';

    protected $guarded = ['id'];

    protected $casts = ['antes' => 'array', 'depois' => 'array'];

    public function lema()
    {
        return $this->belongsTo(Lema::class);
    }

    /** Campos que mudaram: [rótulo, antes, depois]. */
    public function campos(): array
    {
        $a = $this->antes ?? [];
        $d = $this->depois ?? [];

        return array_map(fn ($k) => [$k, $a[$k] ?? null, $d[$k] ?? null], array_keys($a + $d));
    }

    /** Separa o que mudou do que ficou igual: [começo igual, antes, depois, fim igual]. */
    public static function diferenca(?string $a, ?string $d): array
    {
        if ($a === null || $d === null) {
            return ['', $a, $d, ''];
        }
        // no HTML das páginas, espaço em volta das tags não é mudança
        if (preg_match('~</(p|b|i|a|li|h\d|td)>~i', $a.$d)) {
            [$a, $d] = array_map(fn ($v) => ltrim(preg_replace(['~\s*(</?[a-z][^>]*>)\s*~i', '~[\s\x{a0}]+~u', '~ (</?(?:p|ul|ol|li|h\d|table|thead|tbody|tr|blockquote|hr)\b[^>]*>) ~i'], [' $1 ', ' ', " $1\n"], html_entity_decode($v, ENT_NOQUOTES | ENT_HTML5))), [$a, $d]);
        }
        // compara bytes (rápido mesmo em obra inteira) e recua até o limite da palavra
        $n = min(strlen($a), strlen($d));
        $i = strspn($a ^ $d, "\0");
        if ($i < max(strlen($a), strlen($d))) {
            while ($i > 0 && ! ctype_space($a[$i - 1])) {
                $i--;
            }
        }
        $f = min($n - $i, strspn(strrev($a) ^ strrev($d), "\0"));
        while ($f > 0 && ! ctype_space($a[-$f])) {
            $f--;
        }

        return [substr($a, 0, $i), substr($a, $i, strlen($a) - $i - $f), substr($d, $i, strlen($d) - $i - $f), $f ? substr($a, -$f) : ''];
    }

    /** Onde ver o registro hoje; nulo se foi apagado ou não tem tela própria. */
    public function url(): ?string
    {
        if ($this->acao !== 'apagou' && $this->registro_id) {
            $cad = ['hemilema' => 'abreviaturas', 'ultralema' => 'origens', 'autor' => 'autores', 'editora' => 'editoras', 'classe_semantica' => 'semanticas', 'genero' => 'generos', 'lista_item' => 'listas'];
            if ($this->tipo === 'obra') {
                return route('obra', $this->registro_id);
            }
            if ($this->tipo === 'moagem') {
                return route('moagem', $this->registro_id);
            }
            if ($this->tipo === 'moagem_item') {
                return route('moagem.item', $this->registro_id);
            }
            if ($this->tipo === 'pagina') {
                return route('paginas.editar', $this->registro_id);
            }
            if (isset($cad[$this->tipo])) {
                return route('cadastro.editar', [$cad[$this->tipo], $this->registro_id]);
            }
        }

        return $this->lema ? route('verbete', $this->lema) : null;
    }
}
