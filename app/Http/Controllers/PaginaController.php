<?php

namespace App\Http\Controllers;

use App\Models\Pagina;
use App\Models\PaginaVersao;
use App\Services\Auditoria;
use App\Support\Texto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Gestor das páginas do site. */
class PaginaController extends Controller
{
    private const VERSOES = 20;

    public function index()
    {
        return view('paginas.index', ['grupos' => Pagina::orderBy('ordem')->orderBy('id')->get()->groupBy('grupo')]);
    }

    public function criar(Request $r)
    {
        $g = $r->query('grupo');

        return view('paginas.form', ['p' => new Pagina(['grupo' => isset(Pagina::GRUPOS[$g]) ? $g : 'sobre', 'publicada' => true]), 'versao' => null]);
    }

    public function editar(Request $r, Pagina $pagina)
    {
        // ?versao=N abre o texto antigo no editor; só vale depois de gravar
        $v = $r->query('versao') ? $pagina->versoes()->findOrFail((int) $r->query('versao')) : null;
        if ($v) {
            $pagina->fill($v->only(['titulo', 'conteudo', 'conteudo_en']));
        }

        return view('paginas.form', ['p' => $pagina, 'versao' => $v]);
    }

    public function gravar(Request $r, ?Pagina $pagina = null)
    {
        $p = $pagina ?? new Pagina;
        $r->merge(['slug' => Str::limit(Str::slug($r->input('slug') ?: $r->input('titulo')), 60, '')]);
        $d = $r->validate([
            'titulo' => 'required|string|max:150', 'slug' => ['required', 'string', Rule::unique('paginas', 'slug')->ignore($p->id)],
            'grupo' => ['required', Rule::in(array_keys(Pagina::GRUPOS))], 'conteudo' => 'nullable|string|max:400000', 'conteudo_en' => 'nullable|string|max:400000',
        ], ['slug.unique' => 'Já existe uma página com este endereço. Mude o título ou o endereço.', 'slug.required' => 'O título precisa ter letras ou números.']);
        foreach (['conteudo', 'conteudo_en'] as $c) {
            $h = Texto::pagina($d[$c] ?? null);
            $d[$c] = trim(html_entity_decode(strip_tags($h)), " \n\r\t\u{A0}") === '' ? null : $h;
        }
        $d += ['publicada' => $r->boolean('publicada'), 'atualizado_por' => Str::limit($r->user()->name, 100, '')];

        DB::transaction(function () use ($p, $d) {
            if ($p->exists && array_diff_assoc(array_map('strval', array_intersect_key($d, ['titulo' => 1, 'conteudo' => 1, 'conteudo_en' => 1])), array_map('strval', $p->only(['titulo', 'conteudo', 'conteudo_en'])))) {
                PaginaVersao::create(['pagina_id' => $p->id, 'autor' => $p->atualizado_por, 'created_at' => $p->updated_at] + $p->only(['titulo', 'conteudo', 'conteudo_en']));
                $velhas = $p->versoes()->pluck('id')->slice(self::VERSOES);
                PaginaVersao::whereIn('id', $velhas)->delete();
            }
            if (! $p->exists || $p->grupo !== $d['grupo']) {
                $d['ordem'] = (int) Pagina::where('grupo', $d['grupo'])->max('ordem') + 1;
            }
            $p->fill($d)->save();
        });

        return redirect()->route('pagina', $p->slug)->with('ok', $p->publicada ? 'Página gravada e no ar.' : 'Rascunho gravado. Só moderadores veem esta página.');
    }

    /** Sobe ou desce a página dentro do grupo. */
    public function mover(Request $r, Pagina $pagina)
    {
        $d = $r->validate(['para' => 'required|in:cima,baixo']);
        $ids = Pagina::where('grupo', $pagina->grupo)->orderBy('ordem')->orderBy('id')->pluck('id')->all();
        $i = array_search($pagina->id, $ids, true);
        $antes = $i + 1;
        $j = $i + ($d['para'] === 'cima' ? -1 : 1);
        if (isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        }
        DB::transaction(function () use ($ids) {
            foreach ($ids as $n => $id) {
                DB::table('paginas')->where('id', $id)->update(['ordem' => $n + 1]);
            }
        });

        Auditoria::anotar('alterou', $pagina, ['posição no menu' => $antes], ['posição no menu' => array_search($pagina->id, $ids, true) + 1]);

        return redirect()->to(route('paginas').'#p'.$pagina->id);
    }

    public function excluir(Pagina $pagina)
    {
        $pagina->delete();

        return redirect()->route('paginas')->with('ok', "Página “{$pagina->titulo}” excluída.");
    }
}
