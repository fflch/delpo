<?php

namespace App\Http\Controllers;

use App\Models\Atestacao;
use App\Models\ClasseSemantica;
use App\Models\Hemilema;
use App\Models\Lema;
use App\Models\Ultralema;
use App\Services\Busca;
use App\Services\Frequencia;
use App\Support\Grafia;
use App\Support\Morfologia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DicionarioController extends Controller
{
    public function busca(Request $r, Busca $b)
    {
        $q = mb_substr(trim((string) $r->query('q')), 0, 100);
        if ($q === '') {
            return redirect()->route('busca.avancada');
        }
        $ls = $b->simples($q)->with('acepcoes')->paginate(25)->withQueryString();
        if ($ls->total() === 1) {
            return redirect()->route('verbete', $ls->first());
        }

        return view('dicionario.busca', ['q' => $q, 'ls' => $ls, 'termos' => $q]);
    }

    public function sugestoes(Request $r)
    {
        $q = mb_substr((string) $r->query('q'), 0, 60);
        $b = addcslashes(Grafia::busca($q), '%_\\');
        if ($b === '') {
            return response()->json([]);
        }
        $cols = ['id', 'lema', 'data_min', 'provisorio'];
        $ls = Lema::where('busca', $b)->get($cols)
            ->merge(Lema::where('busca', 'like', $b.'%')->orderBy('provisorio')->orderByRaw('LENGTH(busca)')->orderBy('busca')->limit(10)->get($cols));
        if ($ls->count() < 5) {
            $ls = $ls->merge(Lema::whereIn('esqueleto', Grafia::esqueletos($q))->limit(5)->get($cols));
        }

        return response()->json($ls->unique('id')->take(10)->values()->map(fn ($l) => ['id' => $l->id, 'texto' => $l->lema, 'info' => $l->data_min ? substr($l->data_min, 0, 4) : '', 'url' => route('verbete', $l)]));
    }

    public function avancada(Request $r, Busca $b)
    {
        $f = array_map(fn ($v) => is_string($v) ? mb_substr($v, 0, 120) : null, $r->only(Busca::FILTROS));
        $ativos = array_filter($f, fn ($v, $k) => filled($v) && ! in_array($k, ['em', 'ordem', 'tipo_elemento'], true), ARRAY_FILTER_USE_BOTH);
        $ls = $ativos ? $b->avancada($f)->with('acepcoes')->paginate(50)->withQueryString() : null;

        return view('dicionario.avancada', ['f' => $f, 'ativos' => $ativos, 'ls' => $ls] + $this->opcoes());
    }

    private function opcoes(): array
    {
        return Cache::remember('opcoes.busca', 600, fn () => [
            'semanticas' => DB::table('classes_semanticas')->where('n_acepcoes', '>', 0)->orderBy('nome')->pluck('n_acepcoes', 'nome')->all(),
            'origens' => DB::table('acepcoes')->whereNotNull('origem')->groupBy('origem')->orderByRaw('COUNT(*) DESC')->selectRaw('origem, COUNT(*) n')->pluck('n', 'origem')->all(),
            'processos' => DB::table('acepcoes')->whereNotNull('processo')->groupBy('processo')->orderByRaw('COUNT(*) DESC')->selectRaw('processo, COUNT(*) n')->pluck('n', 'processo')->all(),
            'obras' => DB::table('obras')->where('n_contextos', '>', 0)->orderBy('titulo')->get(['id', 'titulo', 'data'])->map(fn ($o) => [$o->id, mb_strimwidth($o->titulo, 0, 70, '…').' ('.substr((string) $o->data, 0, 4).')'])->all(),
            'classes' => Morfologia::CLASSES, 'flexoes' => Morfologia::flexoes(),
        ]);
    }

    public function aleatorio()
    {
        $id = Lema::where('provisorio', false)->whereNotNull('data_min')->inRandomOrder()->value('id') ?? Lema::inRandomOrder()->value('id');
        abort_unless($id, 404);

        return redirect()->route('verbete', $id);
    }

    public function verbete(Lema $lema, Frequencia $fr)
    {
        $lema->load(['acepcoes.elementos.lema', 'acepcoes.ultralemas.origemRemota', 'acepcoes.principal.lema', 'acepcoes.secundarias.lema', 'acepcoes.variantes.flexao', 'flexoes', 'variantes.flexao']);
        $ids = $lema->variantes->pluck('id');
        // por variante: a mais antiga e até 5 outras
        $ats = Atestacao::with(['contexto', 'obra.autores'])->whereIn('variante_id', $ids)->orderBy('data')->orderBy('id')->limit(400)->get();
        $primeiras = $ats->groupBy(fn ($a) => $lema->variantes->firstWhere('id', $a->variante_id)->acepcao_id ?? 0)->map->first();
        $formas = $lema->variantes->where('confianca', '!=', 'baixa')->pluck('forma')->map(fn ($f) => mb_strtolower($f))->push(mb_strtolower($lema->lema))->unique()->values()->all();
        $freq = DB::table('tokens as t')->join('obras as o', 'o.id', '=', 't.obra_id')->whereIn('t.forma', $formas)->whereNotNull('o.data')
            ->groupBy('o.data')->selectRaw('o.data, COUNT(*) n')->get();
        $serie = [];
        foreach ($freq as $l) {
            $serie[(int) substr($l->data, 0, 4)] = ($serie[(int) substr($l->data, 0, 4)] ?? 0) + $l->n;
        }
        $grafico = $serie ? $fr->porPeriodo([$lema->lema => $serie], 50) : null;
        $derivados = Lema::whereIn('id', DB::table('elementos as e')->join('acepcoes as a', 'a.id', '=', 'e.acepcao_id')->where('e.lema_id', $lema->id)->select('a.lema_id'))
            ->where('id', '<>', $lema->id)->orderBy('busca')->limit(120)->get(['id', 'lema', 'data_min', 'provisorio']);
        $etimo = $lema->acepcoes->first(fn ($a) => $a->etimo && $a->origem && $a->origem !== 'português');
        $cognatos = $etimo ? Lema::whereIn('id', DB::table('elementos as e')->join('acepcoes as a', 'a.id', '=', 'e.acepcao_id')->where('e.elemento', $etimo->etimo)->whereNotNull('e.lingua')->select('a.lema_id'))
            ->where('id', '<>', $lema->id)->orderBy('busca')->limit(60)->get(['id', 'lema', 'data_min', 'provisorio']) : collect();
        $viz = fn ($op, $ord) => Lema::where(fn ($w) => $w->where('busca', $op, $lema->busca)->orWhere(fn ($x) => $x->where('busca', $lema->busca)->where('id', $op, $lema->id)))->orderBy('busca', $ord)->orderBy('id', $ord)->first(['id', 'lema']);

        return view('dicionario.verbete', compact('lema', 'ats', 'primeiras', 'grafico', 'derivados', 'cognatos', 'etimo', 'formas') + ['ant' => $viz('<', 'desc'), 'prox' => $viz('>', 'asc')]);
    }

    public function json(Lema $lema)
    {
        $lema->load(['acepcoes', 'flexoes', 'variantes']);

        return response()->json(['lema' => $lema->lema, 'url' => route('verbete', $lema), 'terminus_a_quo' => $lema->data_min, 'ultima_atestacao' => $lema->data_max,
            'provisorio' => $lema->provisorio, 'acepcoes' => $lema->acepcoes->map(fn ($a) => ['id' => $a->id, 'definicao' => strip_tags((string) $a->definicao) ?: null,
                'classe_morfologica' => $a->classe_morf, 'classe_semantica' => $a->classe_sem, 'etimologia' => strip_tags((string) $a->etimologia) ?: null,
                'processo' => $a->processo, 'lingua_de_origem' => $a->origem, 'etimo' => $a->etimo, 'assinatura' => $a->assinatura]),
            'flexoes' => $lema->flexoes->map->only(['forma', 'classificacao']), 'variantes' => $lema->variantes->map->only(['forma', 'data_min'])], 200, [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    public function indice(Request $r, string $letra = 'A')
    {
        $letra = $letra === '0' || $letra === '#' ? '#' : mb_strtoupper(mb_substr(Grafia::semAcento($letra), 0, 1));
        $pre = Grafia::busca($r->query('prefixo'));
        $ls = Lema::where('inicial', $letra)->when($pre, fn ($q) => $q->where('busca', 'like', addcslashes($pre, '%_\\').'%'))
            ->when($r->boolean('datados'), fn ($q) => $q->whereNotNull('data_min'))->orderBy('busca')->paginate(240, ['id', 'lema', 'data_min', 'provisorio'])->withQueryString();
        $prefixos = DB::table('lemas')->where('inicial', $letra)->selectRaw('SUBSTR(busca,1,2) p, COUNT(*) n')->groupBy('p')->having('n', '>', 20)->orderBy('p')->pluck('n', 'p');

        return view('dicionario.indice', compact('letra', 'ls', 'prefixos', 'pre'));
    }

    public function origens()
    {
        $d = Cache::remember('origens', 600, fn () => [
            'origens' => DB::table('acepcoes')->whereNotNull('origem')->groupBy('origem')->selectRaw('origem, COUNT(*) n')->orderByDesc('n')->pluck('n', 'origem')->all(),
            'processos' => DB::table('acepcoes')->whereNotNull('processo')->groupBy('processo')->selectRaw('processo, COUNT(*) n')->orderByDesc('n')->pluck('n', 'processo')->all(),
            'seculos' => DB::table('acepcoes as a')->join('lemas as l', 'l.id', '=', 'a.lema_id')->whereNotNull('l.data_min')->whereNotNull('a.origem')->where('a.processo', 'Étimo direto')
                ->selectRaw('SUBSTR(l.data_min,1,2) s, a.origem, COUNT(DISTINCT l.id) n')->groupBy('s', 'a.origem')->get()->map(fn ($x) => (array) $x)->all(),
        ]);

        return view('dicionario.origens', $d + ['ultralemas' => Ultralema::with('origemRemota')->withCount('acepcoes')->orderBy('ultralema')->get()]);
    }

    public function ultralema(Ultralema $ultralema)
    {
        $ultralema->load('origemRemota', 'descendentes', 'acepcoes.lema');

        return view('dicionario.ultralema', ['u' => $ultralema]);
    }

    public function afixos(Request $r)
    {
        $tipo = $r->query('tipo') === 'prefixo' ? 'prefixo' : 'sufixo';
        $afixo = mb_substr(trim((string) $r->query('afixo')), 0, 40);
        $lista = DB::table('elementos')->where('tipo', $tipo)->groupBy('elemento')->selectRaw('elemento, COUNT(*) n')->having('n', '>=', 5)->orderByDesc('n')->limit(160)->pluck('n', 'elemento');
        $ls = $sec = null;
        if ($afixo !== '') {
            $ids = DB::table('elementos as e')->join('acepcoes as a', 'a.id', '=', 'e.acepcao_id')->where('e.tipo', $tipo)->where('e.elemento', $afixo)->select('a.lema_id');
            $sec = Lema::whereIn('id', $ids)->whereNotNull('data_min')->selectRaw('SUBSTR(data_min,1,2) s, COUNT(*) n')->groupBy('s')->orderBy('s')->pluck('n', 's')->all();
            $ls = Lema::whereIn('id', $ids)->with('acepcoes')->orderByRaw('data_min IS NULL')->orderBy('data_min')->orderBy('busca')->paginate(100)->withQueryString();
        }

        return view('dicionario.afixos', compact('tipo', 'afixo', 'lista', 'ls', 'sec'));
    }

    public function classes()
    {
        $cs = ClasseSemantica::get()->groupBy('grupo');

        return view('dicionario.classes', ['cs' => $cs]);
    }

    public function abreviaturas(Request $r)
    {
        $q = mb_substr(trim((string) $r->query('q')), 0, 60);
        $hs = Hemilema::query()->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('abreviatura', 'like', addcslashes($q, '%_\\').'%')->orWhere('desdobramento', 'like', '%'.addcslashes($q, '%_\\').'%')))
            ->when($r->boolean('corpus'), fn ($w) => $w->where('n_atestacoes', '>', 0))->orderBy('abreviatura')->paginate(60)->withQueryString();
        $hs->load(['atestacoes' => fn ($w) => $w->with('contexto', 'obra.autores')->limit(60)]);

        return view('dicionario.abreviaturas', compact('hs', 'q'));
    }

    public function estatisticas(Frequencia $fr)
    {
        $d = Cache::remember('estatisticas', 600, function () use ($fr) {
            $dec = [];
            foreach (DB::table('lemas')->whereNotNull('data_min')->selectRaw('SUBSTR(data_min,1,4) a, COUNT(*) n')->groupBy('a')->get() as $x) {
                $dec[intdiv((int) $x->a, 50) * 50] = ($dec[intdiv((int) $x->a, 50) * 50] ?? 0) + $x->n;
            }
            ksort($dec);
            $corpus = [];
            foreach ($fr->tamanho() as $a => $n) {
                $corpus[intdiv($a, 50) * 50] = ($corpus[intdiv($a, 50) * 50] ?? 0) + $n;
            }
            $g = fn ($tab, $col, $n = 12) => DB::table($tab)->whereNotNull($col)->groupBy($col)->selectRaw("$col k, COUNT(*) n")->orderByDesc('n')->limit($n)->pluck('n', 'k')->all();

            return ['dec' => $dec, 'corpus' => $corpus, 'morf' => $g('acepcoes', 'classe_morf'), 'sem' => $g('acepcoes', 'classe_sem', 15), 'generos' => $g('obras', 'genero'), 'universos' => $g('obras', 'universo_discursivo'),
                'atest' => DB::table('lemas')->where('n_atestacoes', '>', 0)->orderByDesc('n_atestacoes')->limit(20)->get(['id', 'lema', 'n_atestacoes'])->map(fn ($x) => (array) $x)->all(),
                'n' => ['lemas' => DB::table('lemas')->count(), 'fichas' => DB::table('lemas')->where('provisorio', false)->count(), 'acepcoes' => DB::table('acepcoes')->count(), 'flexoes' => DB::table('flexoes')->count(),
                    'variantes' => DB::table('variantes')->count(), 'atestacoes' => DB::table('atestacoes')->count(), 'obras' => DB::table('obras')->count(), 'contextos' => DB::table('contextos')->count(), 'palavras' => (int) DB::table('obras')->sum('n_palavras')]];
        });

        return view('dicionario.estatisticas', $d);
    }
}
