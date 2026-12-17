<?php

namespace App\Http\Controllers;

use App\Models\Contexto;
use App\Models\Obra;
use App\Services\Frequencia;
use App\Services\Moedor;
use App\Support\Corpus;
use App\Support\Grafia;
use App\Support\Texto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FerramentasController extends Controller
{
    public function moedor()
    {
        return view('ferramentas.moedor');
    }

    public function moer(Request $r, Moedor $m)
    {
        $r->validate(['texto' => 'required_without:arquivo|nullable|string|max:400000', 'arquivo' => 'nullable|file|mimes:txt|max:1024', 'data' => 'required|string|max:12'], ['texto.required_without' => 'Cole um texto ou envie um arquivo .txt.']);
        $data = Texto::lerData($r->input('data'));
        if (! $data) {
            return back()->withInput()->withErrors(['data' => 'Use um ano (1712), mês/ano (03/1890) ou data completa (15/05/1922).']);
        }
        $t = $r->hasFile('arquivo') ? $this->utf8(file_get_contents($r->file('arquivo')->getRealPath())) : $r->input('texto');
        $cs = array_map(fn ($c, $i) => ['id' => $i, 'conteudo' => $c], Corpus::contextos($t), array_keys(Corpus::contextos($t)));
        $res = $m->analisar($cs, $data);

        return view('ferramentas.moedor', ['res' => $res, 'cs' => $cs, 'data' => $data, 'texto' => mb_strlen($t) < 20000 ? $t : null, 'dataTxt' => $r->input('data')]);
    }

    public static function utf8(string $t): string
    {
        return mb_check_encoding($t, 'UTF-8') ? $t : mb_convert_encoding($t, 'UTF-8', 'Windows-1252');
    }

    public function ngram(Request $r, Frequencia $f)
    {
        $q = mb_substr((string) $r->query('q'), 0, 200);
        $passo = in_array((int) $r->query('passo'), [10, 25, 50], true) ? (int) $r->query('passo') : 50;
        $termos = array_slice(array_values(array_filter(array_map('trim', explode(',', $q)), fn ($t) => $t !== '')), 0, 6);

        return view('ferramentas.ngram', ['q' => $q, 'passo' => $passo, 'g' => $termos ? $f->porPeriodo($f->serie($termos), $passo) : null]);
    }

    public function metaplasmador()
    {
        return view('ferramentas.metaplasmador');
    }

    public function ortografia(Request $r)
    {
        $q = mb_substr(trim((string) $r->query('q')), 0, 2000);
        $res = [];
        if ($q !== '') {
            foreach (array_slice(array_values(array_unique(array_map('mb_strtolower', Corpus::palavras($q)))), 0, 150) as $p) {
                $d = DB::table('formas')->where('forma', $p)->get(['lema', 'forma']);
                $atual = $d->isNotEmpty();
                if (! $atual) {
                    $d = DB::table('formas')->whereIn('esqueleto', Grafia::esqueletos($p))->limit(60)->get(['lema', 'forma']);
                }
                $fs = $d->groupBy('forma')->map(fn ($x) => $x->pluck('lema')->unique()->values()->all())->sortBy(fn ($x, $k) => levenshtein(Grafia::busca($p), Grafia::busca($k)));
                $ids = DB::table('lemas')->whereIn('lema', $d->pluck('lema')->unique()->all())->pluck('id', 'lema')->all();
                $res[] = ['p' => $p, 'atual' => $atual, 'formas' => $fs->take(8)->all(), 'ids' => $ids, 'esq' => Grafia::esqueleto($p)];
            }
        }
        $lema = mb_strtolower(mb_substr(trim((string) $r->query('lema')), 0, 60));
        $flex = $lema !== '' ? DB::table('formas')->where('lema', $lema)->orderBy('id')->limit(400)->pluck('forma')->unique()->values() : null;

        return view('ferramentas.ortografia', compact('q', 'res', 'lema', 'flex'));
    }

    public function concordanciador(Request $r, Frequencia $f)
    {
        $q = mb_strtolower(mb_substr(trim((string) $r->query('q')), 0, 120));
        $ordem = $r->query('ordem', 'data');
        $linhas = collect();
        $total = 0;
        if ($q !== '') {
            $ps = array_slice(preg_split('/\s+/u', $q), 0, 6);
            $b = DB::table('tokens as t0')->join('obras as o', 'o.id', '=', 't0.obra_id');
            foreach ($ps as $i => $p) {
                if ($i) {
                    $b->join("tokens as t$i", fn ($j) => $j->on("t$i.contexto_id", '=', 't0.contexto_id')->whereRaw("t$i.posicao = t0.posicao + $i"));
                }
                $f->filtro($b, "t$i.forma", $p);
            }
            if ($d = Texto::lerData($r->query('de'), true)) {
                $b->where('o.data', '>=', $d);
            }
            if ($d = Texto::lerData($r->query('ate'))) {
                $b->where('o.data', '<=', $d);
            }
            if ($o = (int) $r->query('obra')) {
                $b->where('o.id', $o);
            }
            if ($g = $r->query('genero')) {
                $b->where('o.genero', $g);
            }
            $total = (clone $b)->count();
            $hits = $b->orderBy('o.data')->orderBy('t0.contexto_id')->limit(1000)->get(['t0.contexto_id', 't0.posicao', 't0.obra_id']);
            $cs = Contexto::whereIn('id', $hits->pluck('contexto_id')->unique())->get()->keyBy('id');
            $os = Obra::with('autores')->whereIn('id', $hits->pluck('obra_id')->unique())->get()->keyBy('id');
            $n = count($ps);
            $linhas = $hits->map(function ($h) use ($cs, $os, $n) {
                $t = trim(preg_replace('/\s+/u', ' ', Corpus::analisavel($cs[$h->contexto_id]->conteudo)));
                preg_match_all(Corpus::PALAVRA, $t, $m, PREG_OFFSET_CAPTURE);
                $a = $m[0][$h->posicao] ?? null;
                $z = $m[0][$h->posicao + $n - 1] ?? $a;
                if (! $a) {
                    return null;
                }
                $fim = $z[1] + strlen($z[0]);

                return ['esq' => substr($t, 0, $a[1]), 'no' => substr($t, $a[1], $fim - $a[1]), 'dir' => substr($t, $fim), 'contexto' => $h->contexto_id, 'obra' => $os[$h->obra_id]];
            })->filter();
            $dir = fn ($l) => Grafia::busca(mb_substr(trim($l['dir'], ' ,.;:'), 0, 40)) ?: '~'; // sem palavra seguinte: vai para o fim
            $esq = fn ($l) => implode(' ', array_slice(array_reverse(preg_split('/\s+/u', Grafia::busca(mb_substr(trim($l['esq'], ' ,.;:'), -80)))), 0, 4));
            $linhas = match ($ordem) {
                'direita' => $linhas->sortBy($dir)->values(), 'esquerda' => $linhas->sortBy($esq)->values(), default => $linhas->values()
            };
            if ($r->query('formato') === 'csv') {
                return response()->streamDownload(function () use ($linhas) {
                    $s = fopen('php://output', 'w');
                    fwrite($s, "\u{FEFF}");
                    fputcsv($s, ['data', 'autor', 'obra', 'esquerda', 'termo', 'direita'], ';', '"', '');
                    foreach ($linhas as $l) {
                        fputcsv($s, array_map(TrabalhoController::celula(...), [$l['obra']->dataExibida(), $l['obra']->autoria(), $l['obra']->titulo, $l['esq'], $l['no'], $l['dir']]), ';', '"', '');
                    }
                }, 'concordancia-'.(Str::slug($q) ?: 'termo').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
            }
        }

        return view('ferramentas.concordanciador', compact('q', 'linhas', 'total', 'ordem') + [
            'obras' => DB::table('obras')->where('n_contextos', '>', 0)->orderBy('titulo')->get(['id', 'titulo', 'data']),
            'generos' => DB::table('obras')->whereNotNull('genero')->distinct()->orderBy('genero')->pluck('genero')]);
    }
}
