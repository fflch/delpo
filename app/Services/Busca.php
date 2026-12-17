<?php

namespace App\Services;

use App\Models\Lema;
use App\Support\Grafia;
use App\Support\Texto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class Busca
{
    public const FILTROS = ['q', 'em', 'definicao', 'etimologia', 'classe', 'flexao', 'semantica', 'origem', 'processo', 'elemento', 'tipo_elemento', 'de', 'ate', 'obra', 'situacao', 'ordem'];

    /** Caixa única: acha pelo lema, pela grafia antiga ou por flexão/variante. */
    public function simples(string $q): Builder
    {
        $b = Grafia::busca($q);
        $masc = strpbrk($q, '*?') !== false;
        $sql = Lema::query();
        if ($masc) {
            return $sql->where('busca', 'like', Grafia::mascara($q))->orderBy('provisorio')->orderBy('busca');
        }
        $esq = Grafia::esqueletos($q);
        $exatos = DB::table('lemas')->whereIn('busca', DB::table('formas')->where('forma', mb_strtolower(trim($q)))->limit(50)->pluck('lema')->map(fn ($l) => Grafia::busca($l))->all())->pluck('id')->all();
        $ids = DB::table('variantes')->where(fn ($w) => $w->where('busca', $b)->orWhereIn('esqueleto', $esq))->whereNotNull('lema_id')->limit(200)->pluck('lema_id')
            ->merge(DB::table('lemas')->whereIn('busca', $this->lemasDaForma($q, $b, $esq))->limit(200)->pluck('id'))->unique()->all();

        return $sql->where(fn ($w) => $w->where('busca', $b)->orWhereIn('esqueleto', $esq)->orWhereIn('id', $ids)->orWhere('busca', 'like', addcslashes($b, '%_\\').'%'))
            ->orderByRaw('CASE WHEN busca = ? THEN 0 WHEN id IN ('.(implode(',', $exatos) ?: '0').') THEN 1 WHEN esqueleto IN ('.implode(',', array_fill(0, count($esq), '?')).') THEN 2 WHEN id IN ('.(implode(',', $ids) ?: '0').') THEN 3 ELSE 4 END', [$b, ...$esq])
            ->orderBy('provisorio')->orderByDesc('n_atestacoes')->orderBy('busca');
    }

    private function lemasDaForma(string $q, string $b, array $esq): array
    {
        $f = DB::table('formas')->where('forma', mb_strtolower(trim($q)))->limit(50)->pluck('lema');
        if ($f->isEmpty()) {
            $f = DB::table('formas')->whereIn('esqueleto', $esq)->limit(50)->pluck('lema');
        }

        return $f->map(fn ($l) => Grafia::busca($l))->push($b)->unique()->values()->all();
    }

    public function avancada(array $f): Builder
    {
        $v = fn ($k) => isset($f[$k]) && trim((string) $f[$k]) !== '' ? trim((string) $f[$k]) : null;
        $q = Lema::query();
        if ($t = $v('q')) {
            $m = Grafia::mascara($t);
            match ($v('em')) {
                'flexao' => $q->whereHas('flexoes', fn ($w) => $w->where('forma', 'like', strtr(addcslashes(mb_strtolower($t), '%_\\'), ['*' => '%', '?' => '_']))),
                'variante' => $q->whereHas('variantes', fn ($w) => $w->where('busca', 'like', $m)),
                default => $q->where('busca', 'like', $m),
            };
        }
        $ac = [];
        if ($t = $v('definicao')) {
            $ac[] = fn ($w) => $w->where('definicao', 'like', '%'.addcslashes($t, '%_\\').'%');
        }
        if ($t = $v('etimologia')) {
            $ac[] = fn ($w) => $w->where('etimologia', 'like', '%'.addcslashes($t, '%_\\').'%');
        }
        if ($t = $v('classe')) {
            $ac[] = fn ($w) => $w->where('classe_morf', 'like', addcslashes($t, '%_\\').'%');
        }
        if ($t = $v('semantica')) {
            $ac[] = fn ($w) => $w->where('classe_sem', $t);
        }
        if ($t = $v('origem')) {
            // "latim" inclui latim vulgar, medieval, científico…
            $ac[] = fn ($w) => $w->where(fn ($x) => $x->where('origem', $t)->orWhere('origem', 'like', addcslashes($t, '%_\\').' %'));
        }
        if ($t = $v('processo')) {
            $ac[] = fn ($w) => $w->where('processo', $t);
        }
        if ($t = $v('elemento')) {
            $tipo = $v('tipo_elemento');
            $ac[] = fn ($w) => $w->whereHas('elementos', fn ($x) => $x->where('elemento', 'like', strtr(addcslashes($t, '%_\\'), ['*' => '%', '?' => '_']))->when($tipo, fn ($y) => $y->where('tipo', $tipo)));
        }
        if ($ac) {
            $q->whereHas('acepcoes', function ($w) use ($ac) {
                foreach ($ac as $c) {
                    $c($w);
                }
            });
        }
        if ($t = $v('flexao')) {
            $q->whereHas('flexoes', fn ($w) => $w->where('classificacao', 'like', '%'.str_replace(' ', '%', addcslashes($t, '%_\\')).'%'));
        }
        if ($d = Texto::lerData($v('de'), true)) {
            $q->where('data_min', '>=', $d);
        }
        if ($d = Texto::lerData($v('ate'))) {
            $q->where('data_min', '<=', $d);
        }
        if ($o = (int) $v('obra')) {
            $q->whereIn('id', DB::table('atestacoes as a')->join('variantes as v', 'v.id', '=', 'a.variante_id')->where('a.obra_id', $o)->select('v.lema_id'));
        }
        match ($v('situacao')) {
            'atestado' => $q->whereNotNull('data_min'),
            'provisorio' => $q->where('provisorio', true),
            'ficha' => $q->where('provisorio', false),
            default => null,
        };

        return match ($v('ordem')) {
            'data' => $q->orderByRaw('data_min IS NULL')->orderBy('data_min')->orderBy('busca'),
            'frequencia' => $q->orderByDesc('n_atestacoes')->orderBy('busca'),
            default => $q->orderBy('busca'),
        };
    }
}
