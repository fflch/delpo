<?php

namespace App\Services;

use App\Support\Grafia;
use Illuminate\Support\Facades\DB;

/** N-Gram e frequência de formas no corpus, por período. */
class Frequencia
{
    /** Palavras do corpus por ano. */
    public function tamanho(): array
    {
        return DB::table('obras')->whereNotNull('data')->where('n_palavras', '>', 0)
            ->get(['data', 'n_palavras'])->groupBy(fn ($o) => (int) substr($o->data, 0, 4))->map->sum('n_palavras')->sortKeys()->all();
    }

    /**
     * Termos: palavra, expressão de até 5 palavras, máscara (cas*) ou @lema (todas as variantes fichadas).
     *
     * @return array<string,array<int,int>> termo → ano → ocorrências
     */
    public function serie(array $termos): array
    {
        $r = [];
        foreach (array_slice($termos, 0, 6) as $t) {
            $t = mb_strtolower(trim($t));
            if ($t === '') {
                continue;
            }
            $q = DB::table('tokens as t0')->join('obras as o', 'o.id', '=', 't0.obra_id')->whereNotNull('o.data');
            $ps = array_slice(preg_split('/\s+/u', $t), 0, 5);
            foreach ($ps as $i => $p) {
                if ($i) {
                    $q->join("tokens as t$i", fn ($j) => $j->on("t$i.contexto_id", '=', 't0.contexto_id')->whereRaw("t$i.posicao = t0.posicao + $i"));
                }
                $this->filtro($q, "t$i.forma", $p);
            }
            $s = [];
            foreach ($q->selectRaw('o.data, COUNT(*) n')->groupBy('o.data')->get() as $l) {
                $a = (int) substr($l->data, 0, 4);
                $s[$a] = ($s[$a] ?? 0) + $l->n;
            }
            ksort($s);
            $r[$t] = $s;
        }

        return $r;
    }

    public function filtro($q, string $col, string $p): void
    {
        if (str_starts_with($p, '@')) {
            $q->whereIn($col, $this->formasDoLema(mb_substr($p, 1)) ?: ['']);
        } elseif (strpbrk($p, '*?') !== false && mb_strlen(str_replace(['*', '?'], '', $p)) > 0) {
            $q->where($col, 'like', strtr(addcslashes($p, '%_\\'), ['*' => '%', '?' => '_']));
        } else {
            $q->where($col, $p);
        }
    }

    /** @return string[] */
    public function formasDoLema(string $lema): array
    {
        return DB::table('variantes as v')->join('lemas as l', 'l.id', '=', 'v.lema_id')->where('l.busca', Grafia::busca($lema))
            ->where(fn ($q) => $q->whereNull('v.confianca')->orWhere('v.confianca', '<>', 'baixa'))
            ->pluck('v.forma')->map(fn ($f) => mb_strtolower($f))->push(mb_strtolower($lema))->unique()->values()->all();
    }

    /** Agrupa por década e calcula ocorrências por 10 mil palavras. */
    public function porPeriodo(array $serie, int $passo = 10): array
    {
        $tam = [];
        foreach ($this->tamanho() as $a => $n) {
            $p = intdiv($a, $passo) * $passo;
            $tam[$p] = ($tam[$p] ?? 0) + $n;
        }
        ksort($tam);
        $r = ['periodos' => array_keys($tam), 'palavras' => array_values($tam), 'series' => []];
        foreach ($serie as $t => $s) {
            $abs = array_fill_keys(array_keys($tam), 0);
            foreach ($s as $a => $n) {
                $abs[intdiv($a, $passo) * $passo] += $n;
            }
            $r['series'][] = ['nome' => (string) $t, 'abs' => array_values($abs), 'total' => array_sum($abs),
                'rel' => array_map(fn ($n, $x) => round($n / max(1, $x) * 10000, 3), array_values($abs), array_values($tam))];
        }

        return $r;
    }
}
