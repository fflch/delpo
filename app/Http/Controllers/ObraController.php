<?php

namespace App\Http\Controllers;

use App\Models\Autor;
use App\Models\Cidade;
use App\Models\Editora;
use App\Models\Lema;
use App\Models\Obra;
use App\Services\Auditoria;
use App\Services\Indexador;
use App\Services\Moedor;
use App\Support\Corpus;
use App\Support\Texto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ObraController extends Controller
{
    public function index(Request $r)
    {
        $v = fn ($k) => mb_substr(trim((string) $r->query($k)), 0, 120);
        $like = fn ($s) => '%'.addcslashes($s, '%_\\').'%';
        $q = Obra::with('autores', 'editoras')
            ->when($v('q'), fn ($w, $t) => $w->where(fn ($x) => $x->where('titulo', 'like', $like($t))->orWhere('publicacao_titulo', 'like', $like($t))
                ->orWhereHas('autores', fn ($a) => $a->where('alcunha', 'like', $like($t))->orWhere('nome', 'like', $like($t)))))
            ->when($v('genero'), fn ($w, $t) => $w->where('genero', $t))->when($v('universo'), fn ($w, $t) => $w->where('universo_discursivo', $t))
            ->when(Texto::lerData($v('de'), true), fn ($w, $t) => $w->where('data', '>=', $t))->when(Texto::lerData($v('ate')), fn ($w, $t) => $w->where('data', '<=', $t))
            ->when((int) $v('autor'), fn ($w, $t) => $w->whereHas('autores', fn ($a) => $a->where('autores.id', $t)));
        match ($v('ordem')) {
            'titulo' => $q->orderBy('titulo'), 'tamanho' => $q->orderByDesc('n_palavras'), default => $q->orderBy('data')->orderBy('titulo')
        };

        return view('obras.index', ['obras' => $q->paginate(40)->withQueryString(), 'generos' => Obra::whereNotNull('genero')->distinct()->orderBy('genero')->pluck('genero'),
            'universos' => Obra::whereNotNull('universo_discursivo')->distinct()->orderBy('universo_discursivo')->pluck('universo_discursivo'), 'autor' => (int) $v('autor') ? Autor::find((int) $v('autor')) : null]);
    }

    public function show(Obra $obra)
    {
        $obra->load('autores', 'editoras.cidade', 'moagens');
        // lemas cujo terminus a quo é esta obra
        $estreias = Lema::whereNotNull('data_min')->whereIn('id', DB::table('atestacoes as a')->join('variantes as v', 'v.id', '=', 'a.variante_id')->where('a.obra_id', $obra->id)->select('v.lema_id'))
            ->where('data_min', $obra->data)->orderBy('busca');
        $freq = DB::table('tokens')->where('obra_id', $obra->id)->whereRaw('LENGTH(forma) > 4')->groupBy('forma')->selectRaw('forma, COUNT(*) n')->orderByDesc('n')->limit(25)->pluck('n', 'forma');

        return view('obras.show', ['o' => $obra, 'nEstreias' => (clone $estreias)->count(), 'estreias' => $estreias->limit(200)->get(['id', 'lema']), 'freq' => $freq,
            'nFormas' => DB::table('tokens')->where('obra_id', $obra->id)->distinct()->count('forma'), 'nAtest' => DB::table('atestacoes')->where('obra_id', $obra->id)->count()]);
    }

    public function texto(Request $r, Obra $obra)
    {
        if (! $obra->podeLer($r->user())) {
            return $r->user() ? abort(403, 'O texto integral desta obra não está liberado. Os trechos citados nos verbetes são abertos.') : redirect()->guest(route('login'));
        }
        $destaque = mb_substr((string) $r->query('destaque'), 0, 60);
        $cs = $obra->contextos()->withCount('atestacoes')->paginate(200)->withQueryString();

        return view('obras.texto', ['o' => $obra, 'cs' => $cs, 'destaque' => $destaque]);
    }

    public function criar(Request $r)
    {
        return view('obras.form', ['o' => new Obra(['inserido_por' => $r->user()->name, 'texto_publico' => true])] + $this->opcoes());
    }

    public function editar(Obra $obra)
    {
        return view('obras.form', ['o' => $obra->load('autores', 'editoras.cidade'), 'temAtestacao' => DB::table('atestacoes')->where('obra_id', $obra->id)->exists()] + $this->opcoes());
    }

    private function opcoes(): array
    {
        return ['generos' => DB::table('generos')->orderBy('id')->get()->groupBy('universo'), 'suportes' => DB::table('obras')->whereNotNull('suporte')->distinct()->pluck('suporte')];
    }

    public function gravar(Request $r, Indexador $ix, Moedor $m)
    {
        return $this->salvar($r, new Obra, $ix, $m);
    }

    public function atualizar(Request $r, Obra $obra, Indexador $ix, Moedor $m)
    {
        return $this->salvar($r, $obra, $ix, $m);
    }

    private function salvar(Request $r, Obra $o, Indexador $ix, Moedor $m)
    {
        $s = 'nullable|string|max:';
        $d = $r->validate(['titulo' => 'required|string|max:300', 'data_txt' => 'required|string|max:12', 'data_real' => $s.'50', 'publicacao_titulo' => $s.'300', 'publicacao_txt' => $s.'12',
            'local_texto' => $s.'500', 'localizacao' => $s.'500', 'edicao_numero' => $s.'100', 'edicao_volume' => $s.'100', 'edicao_tipo' => $s.'100', 'cota' => $s.'100', 'universo_discursivo' => $s.'100',
            'genero' => $s.'100', 'suporte' => $s.'100', 'concedente' => $s.'100', 'comentarios' => $s.'5000', 'digitado_por' => $s.'200', 'revisado_por' => $s.'200', 'inserido_por' => $s.'200',
            'autores' => $s.'2000', 'editoras' => $s.'2000', 'texto' => $s.'3000000', 'arquivo' => 'nullable|file|mimes:txt|max:4096', 'substituir' => 'nullable|boolean', 'moer' => 'nullable|boolean']);
        $data = Texto::lerData($d['data_txt']);
        if (! $data) {
            return back()->withInput()->withErrors(['data_txt' => 'Use um ano (1712), mês/ano (03/1890) ou data completa (15/05/1922).']);
        }
        $txt = $r->hasFile('arquivo') ? FerramentasController::utf8(file_get_contents($r->file('arquivo')->getRealPath())) : ($d['texto'] ?? '');
        $temAt = $o->exists && DB::table('atestacoes')->where('obra_id', $o->id)->exists();
        if ($r->boolean('substituir') && $temAt) {
            return back()->withInput()->withErrors(['texto' => 'Esta obra já tem palavras datadas. Trocar o texto apagaria essas datações; só é possível acrescentar.']);
        }
        DB::transaction(function () use ($d, $o, $data, $txt, $r, $temAt) {
            $antes = $o->data;
            $ligacoes = fn () => ['autores' => DB::table('obra_autor as oa')->join('autores as a', 'a.id', '=', 'oa.autor_id')->where('oa.obra_id', $o->id)->orderBy('a.alcunha')->get()->map(fn ($a) => $a->alcunha.($a->incerteza ? ' (?)' : '').($a->tipo !== 'intelectual' ? " | {$a->tipo}" : ''))->implode('; '),
                'editoras' => DB::table('obra_editora as oe')->join('editoras as e', 'e.id', '=', 'oe.editora_id')->where('oe.obra_id', $o->id)->orderBy('e.nome')->pluck('e.nome')->implode('; ')];
            $ligadas = $o->exists ? $ligacoes() : [];
            $textoAntes = null;
            $o->fill(collect($d)->except(['data_txt', 'publicacao_txt', 'autores', 'editoras', 'texto', 'arquivo', 'substituir', 'moer'])->all());
            $o->data = $data;
            $o->publicacao_data = Texto::lerData($d['publicacao_txt'] ?? null);
            $o->publicacao_data_real = $d['publicacao_txt'] ?? null;
            $o->texto_publico = $r->boolean('texto_publico');
            $o->save();

            // autores: um por linha; "nome (?)" = autoria incerta; "nome | organizador" = outro papel
            $aut = [];
            foreach (preg_split('/\R/', (string) ($d['autores'] ?? '')) as $l) {
                [$nome, $tipo] = array_map('trim', explode('|', $l, 2)) + [1 => 'intelectual'];
                $inc = str_contains($nome, '(?)');
                $nome = trim(str_replace('(?)', '', $nome));
                if ($nome !== '') {
                    $a = Autor::where('alcunha', $nome)->orWhere('nome', $nome)->first() ?? Autor::create(['alcunha' => mb_substr($nome, 0, 200)]);
                    $aut[$a->id.'|'.$tipo] = ['obra_id' => $o->id, 'autor_id' => $a->id, 'tipo' => mb_substr($tipo, 0, 20) ?: 'intelectual', 'incerteza' => $inc];
                }
            }
            DB::table('obra_autor')->where('obra_id', $o->id)->delete();
            DB::table('obra_autor')->insert(array_values($aut));
            $ed = [];
            foreach (preg_split('/\R/', (string) ($d['editoras'] ?? '')) as $l) {
                [$nome, $cid] = array_map('trim', explode('|', $l, 2)) + [1 => ''];
                if ($nome !== '') {
                    $c = $cid !== '' ? Cidade::firstOrCreate(['nome' => $cid])->id : null;
                    $ed[] = Editora::firstOrCreate(['nome' => $nome, 'cidade_id' => $c])->id;
                }
            }
            $o->editoras()->sync(array_unique($ed));

            if (trim($txt) !== '') {
                if ($r->boolean('substituir')) {
                    $textoAntes = $this->textoDe($o);
                    $o->contextos()->delete();
                    $o->moagens()->delete();
                }
                $n = (int) DB::table('contextos')->where('obra_id', $o->id)->max('ordem');
                foreach (array_chunk(Corpus::contextos($txt), 500) as $lote) {
                    DB::table('contextos')->insert(array_map(function ($c) use (&$n, $o) {
                        return ['obra_id' => $o->id, 'ordem' => ++$n, 'conteudo' => $c];
                    }, $lote));
                }
            }
            Auditoria::anotar('alterou', $o, $ligadas + ['texto' => $textoAntes], $ligacoes() + ['texto' => trim($txt)]);
            if ($temAt && $antes !== $data) {
                DB::table('atestacoes')->where('obra_id', $o->id)->update(['data' => $data]);
            }
        });
        if (trim($txt) !== '') {
            $ix->corpus($o->id);
        }
        if ($temAt) {
            $ix->contagens(DB::table('atestacoes as a')->join('variantes as v', 'v.id', '=', 'a.variante_id')->where('a.obra_id', $o->id)->distinct()->pluck('v.lema_id')->all());
        }
        Cache::flush();
        if ($r->boolean('moer') && $o->contextos()->exists()) {
            return redirect()->route('moagem', $m->moer($o->fresh(), $o->inserido_por ?: $r->user()->name))->with('ok', 'Obra gravada e moída. Escolha uma categoria para começar a fichar.');
        }

        return redirect()->route('obra', $o)->with('ok', 'Obra gravada.');
    }

    private function textoDe(Obra $o): string
    {
        return $o->contextos()->pluck('conteudo')->implode("\n");
    }

    public function excluir(Obra $obra)
    {
        if (DB::table('atestacoes')->where('obra_id', $obra->id)->exists()) {
            return back()->with('erro', 'A obra tem palavras datadas e não pode ser excluída. Exclua antes as atestações.');
        }
        DB::transaction(function () use ($obra) {
            Auditoria::anotar('apagou', $obra, ['texto' => $this->textoDe($obra)], []);
            $obra->delete();
        });
        DB::table('tokens')->where('obra_id', $obra->id)->delete();
        Cache::flush();

        return redirect()->route('obras')->with('ok', 'Obra excluída.');
    }
}
