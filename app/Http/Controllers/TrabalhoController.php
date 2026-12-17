<?php

namespace App\Http\Controllers;

use App\Models\Acepcao;
use App\Models\Atestacao;
use App\Models\Moagem;
use App\Models\MoagemItem;
use App\Models\Obra;
use App\Models\Variante;
use App\Services\Moedor;
use App\Support\Grafia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TrabalhoController extends Controller
{
    public function painel()
    {
        return view('trabalho.painel', ['n' => $this->pendentes(),
            'moagens' => Moagem::with('obra')->withCount(['itens as pendentes' => fn ($q) => $q->where('pendente', true)])->orderByDesc('id')->limit(8)->get(),
            'ultimas' => Atestacao::with('variante.lema', 'obra')->whereNotNull('registrada_em')->orderByDesc('registrada_em')->limit(10)->get()]);
    }

    private function pendentes(): array
    {
        return ['variantes' => Variante::where('confianca', 'baixa')->count(), 'soltas' => Variante::where('confianca', 'nenhuma')->count(),
            'atestacoes' => Atestacao::whereNull('variante_id')->whereNull('hemilema_id')->count(), 'acepcoes' => Acepcao::whereNull('lema_id')->count()];
    }

    public function moagens(Request $r)
    {
        $q = mb_substr((string) $r->query('q'), 0, 100);

        return view('trabalho.moagens', ['q' => $q, 'ms' => Moagem::with('obra.autores')->withCount(['itens', 'itens as pendentes' => fn ($w) => $w->where('pendente', true)])
            ->when($q !== '', fn ($w) => $w->whereHas('obra', fn ($o) => $o->where('titulo', 'like', '%'.addcslashes($q, '%_\\').'%')))->orderByDesc('id')->paginate(40)->withQueryString()]);
    }

    public function moer(Request $r, Obra $obra, Moedor $m)
    {
        if (! $obra->contextos()->exists() || ! $obra->data) {
            return back()->with('erro', 'A obra precisa ter texto e data para ser moída.');
        }

        return redirect()->route('moagem', $m->moer($obra, $r->user()->name))->with('ok', 'Moagem concluída.');
    }

    public function moagem(Request $r, Moagem $moagem)
    {
        $moagem->load('obra.autores');
        $n = $moagem->itens()->selectRaw('classificacao, COUNT(*) n, SUM(pendente) p')->groupBy('classificacao')->orderBy('classificacao')->get();
        $c = $r->query('classe') !== null ? (int) $r->query('classe') : ($n->firstWhere('p', '>', 0) ?? $n->first())?->classificacao;
        $itens = $moagem->itens()->where('classificacao', $c)->when(! $r->boolean('todas'), fn ($q) => $q->where('pendente', true))->with(['ocorrencias' => fn ($q) => $q->with('contexto')])
            ->orderBy('forma')->paginate(50)->withQueryString();

        return view('trabalho.moagem', ['m' => $moagem, 'n' => $n, 'c' => $c, 'itens' => $itens]);
    }

    public function item(MoagemItem $item)
    {
        $item->load('moagem.obra', 'ocorrencias.contexto');

        return view('trabalho.item', ['i' => $item]);
    }

    public function resolver(Request $r, MoagemItem $item)
    {
        $item->update(['pendente' => $r->boolean('pendente')]);

        return $r->expectsJson() ? response()->json(['ok' => true]) : back()->with('ok', $item->pendente ? 'Item devolvido à fila.' : 'Item dispensado.');
    }

    public function excluirMoagem(Moagem $moagem)
    {
        $moagem->delete();

        return redirect()->route('moagens')->with('ok', 'Moagem excluída. As datações feitas a partir dela foram mantidas.');
    }

    public function pendencias(Request $r)
    {
        $t = in_array($r->query('tipo'), ['variantes', 'soltas', 'atestacoes', 'acepcoes'], true) ? $r->query('tipo') : 'variantes';
        $q = mb_substr((string) $r->query('q'), 0, 60);
        $ls = match ($t) {
            'atestacoes' => Atestacao::with('contexto', 'obra')->whereNull('variante_id')->whereNull('hemilema_id')->when($q !== '', fn ($w) => $w->where('forma', 'like', "$q%"))->orderBy('forma'),
            'acepcoes' => Acepcao::whereNull('lema_id')->orderBy('id'),
            default => Variante::with('lema', 'acepcao', 'flexao', 'atestacoes.contexto', 'atestacoes.obra')->where('confianca', $t === 'soltas' ? 'nenhuma' : 'baixa')->when($q !== '', fn ($w) => $w->where('busca', 'like', Grafia::busca($q).'%'))->orderBy('busca'),
        };

        return view('trabalho.pendencias', ['t' => $t, 'q' => $q, 'ls' => $ls->paginate(30)->withQueryString(), 'n' => $this->pendentes()]);
    }

    public function produtividade(Request $r)
    {
        $ano = (int) $r->query('ano') ?: null;
        $q = Atestacao::whereNotNull('colaborador')->when($ano, fn ($w) => $w->where('registrada_em', '>=', "$ano-01-01")->where('registrada_em', '<', ($ano + 1).'-01-01'));

        return view('trabalho.produtividade', ['ano' => $ano, 'anos' => Atestacao::whereNotNull('registrada_em')->selectRaw('SUBSTR(registrada_em,1,4) a, COUNT(*) n')->groupBy('a')->orderBy('a')->pluck('n', 'a'),
            'pessoas' => $q->selectRaw('colaborador, COUNT(*) n, COUNT(DISTINCT obra_id) obras, MIN(registrada_em) de, MAX(registrada_em) ate')->groupBy('colaborador')->orderByDesc('n')->get(),
            'inseriu' => Obra::whereNotNull('inserido_por')->selectRaw('inserido_por p, COUNT(*) n, SUM(n_palavras) w')->groupBy('inserido_por')->orderByDesc('n')->get()]);
    }

    /** Evita que planilhas executem conteúdo iniciado por = + - @. */
    public static function celula($v): string
    {
        $v = (string) $v;

        return preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;
    }

    public function exportar(string $o)
    {
        $q = match ($o) {
            'lemas' => DB::table('acepcoes as a')->join('lemas as l', 'l.id', '=', 'a.lema_id')->orderBy('l.busca')->orderBy('a.ordem')->select('l.lema', 'l.data_min as terminus_a_quo', 'l.data_max as ultima_atestacao', 'l.provisorio', 'a.ordem', 'a.classe_morf', 'a.classe_sem', 'a.definicao', 'a.etimologia', 'a.processo', 'a.origem', 'a.etimo', 'a.grau', 'a.assinatura', 'a.confianca'),
            'atestacoes' => DB::table('atestacoes as t')->leftJoin('variantes as v', 'v.id', '=', 't.variante_id')->leftJoin('lemas as l', 'l.id', '=', 'v.lema_id')->leftJoin('flexoes as f', 'f.id', '=', 'v.flexao_id')->join('obras as o', 'o.id', '=', 't.obra_id')->join('contextos as c', 'c.id', '=', 't.contexto_id')
                ->orderBy('t.data')->orderBy('t.id')->select('l.lema', 'f.classificacao', 't.forma', 't.data', 'o.titulo', 'c.conteudo as contexto', 't.colaborador', 't.registrada_em', 'v.confianca'),
            'obras' => DB::table('obras as o')->orderBy('o.data')->orderBy('o.id')->select('o.*'),
            default => abort(404),
        };

        return response()->streamDownload(function () use ($q) {
            $s = fopen('php://output', 'w');
            fwrite($s, "\u{FEFF}");
            $cab = false;
            // sem buffer de resultados: são mais de 150 mil linhas
            foreach ($q->lazy(5000) as $l) {
                $l = (array) $l;
                if (! $cab) {
                    fputcsv($s, array_keys($l), ';', '"', '');
                    $cab = true;
                }
                fputcsv($s, array_map(self::celula(...), $l), ';', '"', '');
            }
        }, "delpo-$o-".date('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
