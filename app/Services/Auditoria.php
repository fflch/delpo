<?php

namespace App\Services;

use App\Models;
use App\Models\Historico;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Grava o histórico. Os modelos abaixo são observados sozinhos (ver AppServiceProvider);
 * gravações feitas direto pelo DB precisam chamar anotar().
 */
class Auditoria
{
    public const MODELOS = [Models\Lema::class => 'lema', Models\Acepcao::class => 'acepcao', Models\Flexao::class => 'flexao', Models\Variante::class => 'variante', Models\Atestacao::class => 'atestacao',
        Models\Hemilema::class => 'hemilema', Models\Ultralema::class => 'ultralema', Models\Obra::class => 'obra', Models\Contexto::class => 'contexto', Models\Autor::class => 'autor', Models\Editora::class => 'editora',
        Models\Moagem::class => 'moagem', Models\MoagemItem::class => 'moagem_item', Models\ClasseSemantica::class => 'classe_semantica', Models\Genero::class => 'genero', Models\ListaItem::class => 'lista_item',
        Models\Pagina::class => 'pagina', Models\User::class => 'usuario'];

    /** Colunas calculadas pelo sistema: não contam como alteração de ninguém. */
    private const CALCULADAS = ['id', 'created_at', 'updated_at', 'busca', 'esqueleto', 'inicial', 'data_min', 'data_max', 'processo', 'origem', 'etimo', 'provisorio', 'legado', 'atualizado_por', 'publicacao_data', 'registrada_em', 'fonte', 'ordem_menu'];

    private const ROTULOS = ['lema_id' => 'lema', 'acepcao_id' => 'acepção', 'principal_id' => 'acepção principal', 'flexao_id' => 'flexão', 'variante_id' => 'forma', 'contexto_id' => 'trecho', 'obra_id' => 'obra', 'hemilema_id' => 'abreviatura',
        'remota_id' => 'origem remota', 'cidade_id' => 'cidade', 'moagem_id' => 'moagem', 'definicao' => 'definição', 'classe_morf' => 'classe gramatical', 'classe_sem' => 'classe semântica', 'classificacao' => 'classificação', 'confianca' => 'vínculo a conferir',
        'remissao_certa' => 'remissão certa', 'conteudo' => 'texto', 'conteudo_en' => 'texto em inglês', 'titulo' => 'título', 'slug' => 'endereço', 'texto_publico' => 'texto público', 'data_real' => 'data na fonte', 'publicacao_titulo' => 'publicado em',
        'publicacao_data_real' => 'data da publicação', 'localizacao' => 'link ou lugar do original', 'local_texto' => 'local em que foi escrito', 'edicao_numero' => 'edição', 'edicao_volume' => 'volume', 'edicao_tipo' => 'tipo de edição', 'comentarios' => 'comentários',
        'comentario' => 'comentário', 'universo_discursivo' => 'universo discursivo', 'genero' => 'gênero', 'dominio' => 'domínio', 'lingua' => 'língua', 'pseudonimo' => 'pseudônimo', 'codigo' => 'código', 'especificos' => 'significados específicos',
        'nivel' => 'nível', 'name' => 'nome', 'codpes' => 'número USP', 'posicao' => 'posição'];

    public static function observar(): void
    {
        foreach (array_keys(self::MODELOS) as $m) {
            $m::created(fn ($o) => self::evento('inseriu', $o, [], $o->getAttributes()));
            $m::updated(fn ($o) => self::evento('alterou', $o, array_intersect_key($o->getRawOriginal(), $o->getChanges()), $o->getChanges()));
            $m::deleted(fn ($o) => self::evento('apagou', $o, $o->getRawOriginal(), []));
        }
    }

    /** Para o que não passa pelos modelos. $antes e $depois: rótulo => valor. */
    public static function anotar(string $acao, Model $o, array $antes, array $depois): void
    {
        foreach (array_keys($antes + $depois) as $k) {
            if ($acao === 'alterou' && (string) ($antes[$k] ?? '') === (string) ($depois[$k] ?? '')) {
                unset($antes[$k], $depois[$k]);
            }
        }
        $antes = array_filter($antes, fn ($v) => filled($v));
        $depois = array_filter($depois, fn ($v) => filled($v));
        if ($acao === 'alterou' && ! $antes && ! $depois) {
            return;
        }
        $u = auth()->user();
        Historico::create(['user_id' => $u?->id, 'autor' => Str::limit($u->name ?? ($o instanceof Models\User ? (string) $o->name : 'Sistema'), 150, ''), 'acao' => $acao, 'tipo' => self::MODELOS[$o::class], 'registro_id' => $o->getKey(),
            'titulo' => Str::limit(strip_tags(self::titulo($o)), 245), 'lema_id' => $o instanceof Models\Lema ? $o->id : ($o instanceof Models\Atestacao ? $o->variante?->lema_id : $o->getAttribute('lema_id')),
            'antes' => $antes ?: null, 'depois' => $depois ?: null]);
    }

    private static function evento(string $acao, Model $o, array $antes, array $depois): void
    {
        // do usuário só interessam nome, número e nível; e-mail e senha nunca vão para o histórico
        $vale = fn ($v, $k) => $o instanceof Models\User ? ($k === 'nivel' || $acao !== 'alterou' && in_array($k, ['name', 'codpes'], true)) : ! in_array($k, self::CALCULADAS, true) && ! str_starts_with($k, 'n_');
        $f = fn ($x) => collect($x)->filter($vale)->mapWithKeys(fn ($v, $k) => [self::ROTULOS[$k] ?? str_replace('_', ' ', $k) => self::legivel($k, $v, $o)])->all();
        self::anotar($acao, $o, $f($antes), $f($depois));
    }

    /** Troca números internos por nomes. */
    private static function legivel(string $k, $v, Model $o): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }

        return match (true) {
            $k === 'lema_id' => Models\Lema::find($v)?->lema ?? "nº $v",
            $k === 'obra_id' => Models\Obra::find($v)?->titulo ?? "nº $v",
            $k === 'variante_id' => Models\Variante::find($v)?->forma ?? "nº $v",
            $k === 'hemilema_id' => Models\Hemilema::find($v)?->abreviatura ?? "nº $v",
            $k === 'remota_id' => Models\Ultralema::find($v)?->ultralema ?? "nº $v",
            $k === 'contexto_id' => Models\Contexto::find($v)?->conteudo ?? "nº $v",
            $k === 'flexao_id' => ($f = Models\Flexao::find($v)) ? trim($f->forma.' '.$f->classificacao) : "nº $v",
            in_array($k, ['acepcao_id', 'principal_id'], true) => ($a = Models\Acepcao::find($v)) ? trim("nº $v ".Str::limit(strip_tags((string) $a->definicao), 80)) : "nº $v",
            $k === 'nivel' => Models\User::NIVEIS[(int) $v] ?? (string) $v,
            $k === 'classificacao' && $o instanceof Models\MoagemItem => Moedor::CLASSES[$v][0] ?? (string) $v,
            $k === 'confianca' => ['alta' => 'não', 'media' => 'sim, confiança média', 'baixa' => 'sim, confiança baixa', 'nenhuma' => 'sem lema'][$v] ?? (string) $v,
            ($o->getCasts()[$k] ?? '') === 'boolean' => $v ? 'sim' : 'não',
            default => (string) $v,
        };
    }

    private static function titulo(Model $o): string
    {
        return (string) match ($o::class) {
            Models\Lema::class => $o->lema,
            Models\Acepcao::class => ($o->lema()->value('lema') ?? 'sem lema').", acepção {$o->ordem}",
            Models\Atestacao::class => $o->forma.' em '.Models\Obra::whereKey($o->obra_id)->value('titulo'),
            Models\Contexto::class, Models\Moagem::class => Models\Obra::whereKey($o->obra_id)->value('titulo'),
            Models\Hemilema::class => $o->abreviatura,
            Models\Ultralema::class => $o->ultralema,
            Models\Autor::class => $o->alcunha,
            Models\Editora::class, Models\ClasseSemantica::class => $o->nome,
            Models\Genero::class => $o->genero,
            Models\ListaItem::class => $o->item,
            Models\User::class => $o->name,
            default => $o->titulo ?? $o->forma,
        };
    }
}
