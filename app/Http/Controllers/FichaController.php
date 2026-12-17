<?php

namespace App\Http\Controllers;

use App\Models\Acepcao;
use App\Models\AcepcaoRevisao;
use App\Models\Atestacao;
use App\Models\Contexto;
use App\Models\Flexao;
use App\Models\Hemilema;
use App\Models\Lema;
use App\Models\MoagemItem;
use App\Models\Obra;
use App\Models\Ultralema;
use App\Models\Variante;
use App\Services\Auditoria;
use App\Services\Busca;
use App\Services\Indexador;
use App\Support\Grafia;
use App\Support\Morfologia;
use App\Support\Texto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Fichas lexicográficas: uma tela só para lema, acepção, flexão, variante e datação. */
class FichaController extends Controller
{
    public function __construct(private Indexador $ix) {}

    private function listas(): array
    {
        return ['classes' => Morfologia::CLASSES, 'flexoes' => Morfologia::flexoes(), 'semanticas' => DB::table('classes_semanticas')->orderByRaw('codigo IS NULL')->orderByDesc('n_acepcoes')->pluck('nome')];
    }

    public function nova(Request $r, Busca $b)
    {
        $at = $r->query('atestacao') ? Atestacao::with('contexto.obra.autores')->findOrFail((int) $r->query('atestacao')) : null;
        $ctx = $at?->contexto ?? ($r->query('contexto') ? Contexto::with('obra.autores')->findOrFail((int) $r->query('contexto')) : null);
        $forma = mb_substr(trim((string) ($at?->forma ?? $r->query('forma'))), 0, 120);
        $lema = $r->query('lema') ? Lema::find((int) $r->query('lema')) : null;

        return view('fichas.nova', ['ctx' => $ctx, 'forma' => $forma, 'lema' => $lema, 'item' => $r->query('item') ? MoagemItem::find((int) $r->query('item')) : null, 'at' => $at,
            'sugestoes' => $forma !== '' && ! $lema ? $b->simples($forma)->limit(8)->get() : collect(), 'obras' => $ctx ? collect() : Obra::orderBy('titulo')->get(['id', 'titulo', 'data']),
            'hemilemas' => Hemilema::where('abreviatura', rtrim($forma, '.'))->orWhere('abreviatura', mb_strtolower(rtrim($forma, '.')))->limit(5)->get()] + $this->listas());
    }

    /** Acepções, flexões e variantes do lema escolhido, para o formulário. */
    public function partes(Lema $lema)
    {
        return response()->json(['id' => $lema->id, 'lema' => $lema->lema, 'data' => $lema->data_min ? Texto::data($lema->data_min) : null,
            'acepcoes' => $lema->acepcoes->map(fn ($a) => ['id' => $a->id, 'texto' => $a->ordem.'. '.(strip_tags((string) $a->definicao) ?: $a->classe_sem ?: 'sem definição').($a->classe_morf ? ' ('.$a->classe_morf.')' : '').($a->etimologia ? ' — '.mb_strimwidth(strip_tags($a->etimologia), 0, 60, '…') : '')]),
            'flexoes' => $lema->flexoes->map(fn ($f) => ['id' => $f->id, 'acepcao' => $f->acepcao_id, 'texto' => ($f->forma ?: '—').' · '.($f->classificacao ?: 'sem classificação')])]);
    }

    public function gravar(Request $r)
    {
        $s = 'nullable|string|max:';
        $d = $r->validate(['forma' => 'required|string|max:120', 'contexto_id' => 'nullable|integer|exists:contextos,id', 'obra_id' => 'required_without:contexto_id|nullable|integer|exists:obras,id',
            'contexto' => 'required_without:contexto_id|nullable|string|max:4000', 'tipo' => 'required|in:palavra,abreviatura', 'hemilema_desdobramento' => $s.'190',
            'lema_id' => 'nullable|integer|exists:lemas,id', 'lema_novo' => $s.'120', 'acepcao_id' => 'nullable|integer|exists:acepcoes,id', 'definicao' => $s.'5000', 'etimologia' => $s.'20000', 'classe_morf' => $s.'120',
            'classe_sem' => $s.'120', 'flexao_id' => 'nullable|integer|exists:flexoes,id', 'flexao_forma' => $s.'120', 'flexao_classe' => $s.'250', 'assinatura' => $s.'128', 'colaborador' => 'required|string|max:200',
            'item' => 'nullable|integer', 'atestacao_id' => 'nullable|integer|exists:atestacoes,id'],
            ['contexto.required_without' => 'Digite o trecho onde a palavra aparece.', 'obra_id.required_without' => 'Escolha a obra.']);
        if ($d['tipo'] === 'palavra' && empty($d['lema_id']) && blank($d['lema_novo'] ?? null)) {
            throw ValidationException::withMessages(['lema_novo' => 'Escolha um lema da lista ou escreva um novo.']);
        }
        $volta = null;
        DB::transaction(function () use ($d, &$volta) {
            if (! empty($d['contexto_id'])) {
                $ctx = Contexto::findOrFail($d['contexto_id']);
            } else {
                $ctx = Contexto::create(['obra_id' => $d['obra_id'], 'ordem' => (int) DB::table('contextos')->where('obra_id', $d['obra_id'])->max('ordem') + 1, 'conteudo' => trim($d['contexto'])]);
            }
            $obra = $ctx->obra;
            $at = ! empty($d['atestacao_id']) ? Atestacao::findOrFail($d['atestacao_id']) : new Atestacao;
            $base = ['contexto_id' => $ctx->id, 'obra_id' => $obra->id, 'forma' => $d['forma'], 'data' => $obra->data, 'colaborador' => $d['colaborador'], 'registrada_em' => $at->registrada_em ?? now()];
            if ($d['tipo'] === 'abreviatura') {
                $h = Hemilema::firstOrCreate(['abreviatura' => rtrim($d['forma'], '.'), 'desdobramento' => $d['hemilema_desdobramento'] ?? null], ['fonte' => 'corpus']);
                $at->fill($base + ['hemilema_id' => $h->id])->save();
                $h->update(['n_atestacoes' => $h->atestacoes()->count()]);
            } else {
                $lema = ! empty($d['lema_id']) ? Lema::findOrFail($d['lema_id']) : $this->lemaNovo($d['lema_novo']);
                $ac = ! empty($d['acepcao_id']) ? $lema->acepcoes()->findOrFail($d['acepcao_id']) : null;
                if (! $ac && array_filter([$d['definicao'] ?? null, $d['etimologia'] ?? null, $d['classe_morf'] ?? null, $d['classe_sem'] ?? null], fn ($x) => filled($x))) {
                    $ac = $lema->acepcoes()->create(['ordem' => $lema->acepcoes()->max('ordem') + 1, 'definicao' => Texto::html($d['definicao'] ?? null) ?: null, 'etimologia' => Texto::html($d['etimologia'] ?? null) ?: null,
                        'classe_morf' => $d['classe_morf'] ?? null, 'classe_sem' => $d['classe_sem'] ?? null, 'assinatura' => $d['assinatura'] ?? null, 'colaborador' => $d['colaborador']]);
                    $this->ix->etimologias(collect([$ac->id]));
                }
                $fl = ! empty($d['flexao_id']) ? $lema->flexoes()->findOrFail($d['flexao_id']) : null;
                if (! $fl && (filled($d['flexao_forma'] ?? null) || filled($d['flexao_classe'] ?? null))) {
                    $fl = Flexao::firstOrCreate(['lema_id' => $lema->id, 'forma' => $d['flexao_forma'] ?: mb_strtolower($d['forma']), 'classificacao' => $d['flexao_classe'] ?? null], ['acepcao_id' => $ac?->id, 'assinatura' => $d['assinatura'] ?? null]);
                }
                $v = Variante::firstOrCreate(['lema_id' => $lema->id, 'acepcao_id' => $ac?->id, 'flexao_id' => $fl?->id, 'forma' => $d['forma']], ['busca' => Grafia::busca($d['forma']), 'esqueleto' => Grafia::esqueleto($d['forma'])]);
                if (! $at->exists) {
                    $at = Atestacao::where('variante_id', $v->id)->where('contexto_id', $ctx->id)->first() ?? $at;
                }
                $at->fill($base + ['variante_id' => $v->id])->save();
                if ($lema->provisorio) {
                    $lema->update(['provisorio' => false]);
                }
                if ($ac?->provisorio) {
                    $ac->update(['provisorio' => false]);
                }
                $this->ix->contagens([$lema->id]);
                $volta = route('verbete', $lema);
            }
            if (empty($d['contexto_id'])) {
                $this->ix->corpus($obra->id);
            }
            if (! empty($d['item'])) {
                MoagemItem::find($d['item'])?->update(['pendente' => false]);
                $volta = ($i = MoagemItem::find($d['item'])) ? route('moagem', [$i->moagem_id, 'classe' => $i->classificacao]) : $volta;
            }
        });
        Cache::flush();

        return redirect($volta ?? route('abreviaturas', ['q' => rtrim($d['forma'], '.')]))->with('ok', 'Ficha gravada: “'.$d['forma'].'” datada.');
    }

    private function lemaNovo(string $n): Lema
    {
        $n = trim(preg_replace('/\s+/u', ' ', $n));

        return Lema::firstOrCreate(['lema' => $n], ['busca' => Grafia::busca($n), 'esqueleto' => Grafia::esqueleto($n), 'inicial' => Grafia::inicial($n), 'provisorio' => false]);
    }

    public function lema(Request $r, Lema $lema)
    {
        $d = $r->validate(['lema' => 'required|string|max:120']);
        $n = trim($d['lema']);
        if (Lema::where('lema', $n)->where('id', '<>', $lema->id)->exists()) {
            return back()->with('erro', "Já existe o lema “{$n}”. Mova as acepções para ele.");
        }
        $lema->update(['lema' => $n, 'busca' => Grafia::busca($n), 'esqueleto' => Grafia::esqueleto($n), 'inicial' => Grafia::inicial($n)]);

        return redirect()->route('verbete', $lema)->with('ok', 'Lema renomeado.');
    }

    public function excluirLema(Lema $lema)
    {
        if ($lema->variantes()->exists()) {
            return back()->with('erro', 'O lema tem formas datadas. Mova ou exclua as variantes antes.');
        }
        // uma a uma, para cada perda ficar no histórico
        DB::transaction(function () use ($lema) {
            $lema->acepcoes->each->delete();
            $lema->flexoes->each->delete();
            $lema->delete();
        });
        Cache::flush();

        return redirect()->route('inicio')->with('ok', "Lema “{$lema->lema}” excluído.");
    }

    public function acepcao(Acepcao $acepcao)
    {
        $acepcao->load('lema', 'revisoes', 'ultralemas', 'principal.lema', 'elementos');

        return view('fichas.acepcao', ['a' => $acepcao, 'ultralemas' => Ultralema::orderBy('ultralema')->get()] + $this->listas());
    }

    public function salvarAcepcao(Request $r, Acepcao $acepcao)
    {
        $s = 'nullable|string|max:';
        $d = $r->validate(['definicao' => $s.'5000', 'etimologia' => $s.'20000', 'classe_morf' => $s.'120', 'classe_sem' => $s.'120', 'grau' => ['nullable', 'regex:/^[1-5](\+{1,2}|-{1,2})?$/'], 'assinatura' => $s.'128', 'colaborador' => $s.'200',
            'ordem' => 'required|integer|min:1|max:999', 'lema_destino' => $s.'120', 'principal_id' => 'nullable|integer|exists:acepcoes,id', 'remissao_incerta' => 'nullable|boolean', 'ultralemas' => 'array', 'ultralemas.*' => 'integer|exists:ultralemas,id'],
            ['grau.regex' => 'O grau vai de 1 a 5, com + ou - opcionais (ex.: 4+).']);
        if (($d['principal_id'] ?? null) == $acepcao->id) {
            $d['principal_id'] = null;
        }
        // hiperlema tem um nível só: a principal não pode ser secundária de outra
        if (! empty($d['principal_id']) && ($p = Acepcao::find($d['principal_id']))->principal_id) {
            $d['principal_id'] = $p->principal_id == $acepcao->id ? null : $p->principal_id;
        }
        $lemaAntigo = $acepcao->lema_id;
        DB::transaction(function () use ($acepcao, $d, $r) {
            $novo = ['definicao' => Texto::html($d['definicao'] ?? null) ?: null, 'etimologia' => Texto::html($d['etimologia'] ?? null) ?: null, 'classe_morf' => $d['classe_morf'] ?? null, 'classe_sem' => $d['classe_sem'] ?? null];
            if (array_diff_assoc(array_map('strval', $novo), array_map('strval', $acepcao->only(array_keys($novo))))) {
                AcepcaoRevisao::create(['acepcao_id' => $acepcao->id, 'created_at' => now()] + $acepcao->only(['etimologia', 'definicao', 'classe_morf', 'classe_sem', 'assinatura', 'colaborador']));
            }
            $acepcao->fill($novo + ['grau' => $d['grau'] ?? null, 'assinatura' => $d['assinatura'] ?? null, 'colaborador' => $d['colaborador'] ?? null, 'ordem' => $d['ordem'],
                'principal_id' => $d['principal_id'] ?? null, 'remissao_certa' => ! $r->boolean('remissao_incerta'), 'provisorio' => false, 'confianca' => null]);
            if (filled($d['lema_destino'] ?? null) && trim($d['lema_destino']) !== $acepcao->lema?->lema) {
                $acepcao->lema_id = $this->lemaNovo($d['lema_destino'])->id;
                foreach (['variantes', 'flexoes'] as $t) {
                    DB::table($t)->where('acepcao_id', $acepcao->id)->update(['lema_id' => $acepcao->lema_id]);
                }
            }
            $acepcao->save();
            $raizes = fn () => $acepcao->ultralemas()->pluck('ultralema')->map(fn ($u) => strip_tags($u))->sort()->implode(', ');
            $antes = $raizes();
            $acepcao->ultralemas()->sync($d['ultralemas'] ?? []);
            Auditoria::anotar('alterou', $acepcao, ['raízes' => $antes], ['raízes' => $raizes()]);
            if ($acepcao->lema_id) {
                Lema::whereKey($acepcao->lema_id)->update(['provisorio' => false]);
            }
        });
        $this->ix->etimologias(collect([$acepcao->id]));
        $this->ix->contagens([$acepcao->lema_id, $lemaAntigo]);
        $this->ix->classes();
        Cache::flush();

        return redirect($acepcao->lema_id ? route('verbete', $acepcao->lema_id) : route('pendencias'))->with('ok', 'Acepção gravada. A versão anterior ficou no histórico.');
    }

    public function excluirAcepcao(Acepcao $acepcao)
    {
        $l = $acepcao->lema_id;
        $acepcao->delete();
        $this->ix->contagens([$l]);
        Cache::flush();

        return redirect($l ? route('verbete', $l) : route('pendencias'))->with('ok', 'Acepção excluída. As formas datadas continuam no lema.');
    }

    public function variante(Variante $variante)
    {
        $variante->load('lema.acepcoes', 'lema.flexoes', 'flexao', 'atestacoes.contexto', 'atestacoes.obra.autores');

        return view('fichas.variante', ['v' => $variante, 'sugestoes' => app(Busca::class)->simples($variante->forma)->limit(8)->get()] + $this->listas());
    }

    public function salvarVariante(Request $r, Variante $variante)
    {
        $d = $r->validate(['lema' => 'required|string|max:120', 'acepcao_id' => 'nullable|integer', 'flexao_forma' => 'nullable|string|max:120', 'flexao_classe' => 'nullable|string|max:250']);
        $antigo = $variante->lema_id;
        $lema = $this->lemaNovo($d['lema']);
        $ac = $lema->acepcoes()->whereKey($d['acepcao_id'] ?? 0)->value('id');
        $fl = filled($d['flexao_forma'] ?? null) || filled($d['flexao_classe'] ?? null)
            ? Flexao::firstOrCreate(['lema_id' => $lema->id, 'forma' => $d['flexao_forma'] ?? null, 'classificacao' => $d['flexao_classe'] ?? null], ['acepcao_id' => $ac]) : null;
        $variante->update(['lema_id' => $lema->id, 'acepcao_id' => $ac, 'flexao_id' => $fl?->id, 'confianca' => null]);
        if ($lema->provisorio) {
            $lema->update(['provisorio' => false]);
        }
        $this->ix->contagens([$antigo, $lema->id]);
        Cache::flush();

        return redirect()->route('pendencias')->with('ok', "“{$variante->forma}” agora é variante de “{$lema->lema}”.");
    }

    public function confirmar(Variante $variante)
    {
        abort_unless($variante->lema_id, 422);
        $variante->update(['confianca' => null]);

        return back()->with('ok', "Vínculo de “{$variante->forma}” confirmado.");
    }

    public function excluirAtestacao(Atestacao $atestacao)
    {
        $v = $atestacao->variante;
        $atestacao->delete();
        if ($v) {
            $l = $v->lema_id;
            if (! $v->atestacoes()->exists()) {
                $v->delete();
            }
            $this->ix->contagens([$l]);
        }
        Cache::flush();

        return back()->with('ok', 'Atestação excluída e datas recalculadas.');
    }
}
