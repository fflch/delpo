<?php

namespace App\Http\Controllers;

use App\Models;
use App\Support\Texto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Telas de cadastro simples, descritas por configuração. */
class CadastroController extends Controller
{
    /** tipo => título, modelo, nível, explicação, colunas da lista, campos [rótulo, tipo, regra, ajuda] */
    private function tipo(string $t): array
    {
        $c = [
            'origens' => ['Origens (ultralemas)', Models\Ultralema::class, 3, 'Ultralema é a raiz de onde vêm várias palavras do português. A origem comum é o étimo documentado; a remota é reconstruída e leva asterisco (*SÉH₂UL-).', ['ultralema', 'lingua'],
                ['ultralema' => ['Ultralema', 'texto', 'required|string|max:120', 'Raízes em maiúsculas, com hífen: SOL-'], 'lingua' => ['Língua', 'texto', 'nullable|string|max:60', 'latim, grego, indoeuropeu…'], 'remota' => ['É origem remota', 'sim', 'nullable|boolean', ''],
                    'remota_id' => ['Vem da origem remota', 'ultralema', 'nullable|integer|exists:ultralemas,id', 'Só para origens comuns'], 'comentario' => ['Comentário etimológico', 'area', 'nullable|string|max:20000', 'Cognatos, leis fonéticas, bibliografia. Aceita <i> e <b>.'],
                    'assinatura' => ['Assinatura', 'texto', 'nullable|string|max:200', 'Sigla de quem assina'], 'colaborador' => ['Nome de quem registrou', 'texto', 'nullable|string|max:200', '']]],
            'abreviaturas' => ['Abreviaturas (hemilemas)', Models\Hemilema::class, 3, 'Formas abreviadas encontradas nos textos e o que significam. O Moedor usa esta lista para reconhecê-las.', ['abreviatura', 'desdobramento', 'n_atestacoes'],
                ['abreviatura' => ['Abreviatura', 'texto', 'required|string|max:60', 'Sem o ponto final'], 'desdobramento' => ['Desdobramento', 'texto', 'nullable|string|max:190', ''], 'nota' => ['Nota', 'texto', 'nullable|string|max:250', '']]],
            'autores' => ['Autores', Models\Autor::class, 3, 'Autores das obras do corpus.', ['alcunha', 'nome', 'nascimento', 'morte'],
                ['alcunha' => ['Como é conhecido', 'texto', 'required|string|max:200', 'Machado de Assis'], 'nome' => ['Nome completo', 'texto', 'nullable|string|max:200', ''], 'pseudonimo' => ['Pseudônimo', 'texto', 'nullable|string|max:100', ''],
                    'nascimento' => ['Nascimento', 'texto', 'nullable|string|max:50', 'Como na fonte: 1839, ca. 1520'], 'morte' => ['Morte', 'texto', 'nullable|string|max:50', ''], 'biografia' => ['Biografia', 'area', 'nullable|string|max:5000', '']]],
            'editoras' => ['Editoras', Models\Editora::class, 3, 'Editoras e tipografias.', ['nome'], ['nome' => ['Nome', 'texto', 'required|string|max:200', '']]],
            'semanticas' => ['Classes semânticas', Models\ClasseSemantica::class, 4, 'Palavras-chave para o campo “classe semântica”. Segundo o manual, uma classe nova deve passar pela reunião do grupo.', ['codigo', 'nome', 'grupo', 'n_acepcoes'],
                ['codigo' => ['Código', 'texto', 'nullable|string|max:10', 'Numeração do Anexo C'], 'nome' => ['Nome', 'texto', 'required|string|max:150', ''], 'grupo' => ['Grupo', 'texto', 'nullable|string|max:60', 'Biofatos, Manufatos, Sociofatos, Psicofatos…'], 'definicao' => ['Definição', 'area', 'nullable|string|max:5000', ''], 'especificos' => ['Significados específicos', 'area', 'nullable|string|max:5000', '']]],
            'generos' => ['Gêneros textuais', Models\Genero::class, 4, 'Classificação das obras (Anexo A do manual).', ['dominio', 'universo', 'genero'],
                ['dominio' => ['Domínio', 'texto', 'nullable|string|max:100', ''], 'universo' => ['Universo discursivo', 'texto', 'required|string|max:120', ''], 'genero' => ['Gênero', 'texto', 'required|string|max:150', '']]],
            'listas' => ['Listas do Moedor', Models\ListaItem::class, 4, 'Listas de apoio. antroponimos e toponimos: nomes próprios. gramaticais: palavras de função. homonimos: 1 = tem homônimo. algarismos: números romanos (ignorados). cardoso1562: vocabulário de Jerônimo Cardoso, usado como data de apoio.', ['lista', 'item', 'valor'],
                ['lista' => ['Lista', 'texto', 'required|in:antroponimos,toponimos,gramaticais,homonimos,algarismos,cardoso1562', ''], 'item' => ['Palavra', 'texto', 'required|string|max:120', ''], 'valor' => ['Valor', 'texto', 'nullable|string|max:250', '']]],
        ][$t] ?? abort(404);
        abort_if(auth()->user()->nivel() < $c[2], 403, 'Este cadastro é restrito a moderadores.');

        return array_combine(['titulo', 'modelo', 'nivel', 'ajuda', 'colunas', 'campos'], $c);
    }

    public function index(Request $r, string $tipo)
    {
        $t = $this->tipo($tipo);
        $q = mb_substr(trim((string) $r->query('q')), 0, 80);
        $ls = $t['modelo']::query()->when($q !== '', fn ($w) => $w->where(function ($x) use ($t, $q) {
            foreach (array_diff($t['colunas'], ['created_at', 'n_atestacoes', 'n_acepcoes']) as $c) {
                $x->orWhere($c, 'like', '%'.addcslashes($q, '%_\\').'%');
            }
        }));
        $ls->orderBy($t['colunas'][0])->orderBy('id');

        return view('trabalho.cadastro', ['tipo' => $tipo, 't' => $t, 'q' => $q, 'ls' => $ls->paginate(50)->withQueryString()]);
    }

    public function form(string $tipo, ?int $id = null)
    {
        $t = $this->tipo($tipo);

        return view('trabalho.cadastro-form', ['tipo' => $tipo, 't' => $t, 'o' => $id ? $t['modelo']::findOrFail($id) : new $t['modelo'], 'ultralemas' => $tipo === 'origens' ? Models\Ultralema::where('remota', true)->orderBy('ultralema')->get() : collect()]);
    }

    public function gravar(Request $r, string $tipo, ?int $id = null)
    {
        $t = $this->tipo($tipo);
        $regras = array_filter(array_map(fn ($c) => $c[2], $t['campos']));
        $d = $r->validate($regras);
        foreach ($t['campos'] as $k => $c) {
            if ($c[1] === 'sim') {
                $d[$k] = $r->boolean($k);
            } elseif ($c[1] === 'area' && isset($d[$k])) {
                $d[$k] = Texto::html($d[$k]);
            }
        }
        if ($tipo === 'origens' && $id && ($d['remota_id'] ?? null) == $id) {
            $d['remota_id'] = null;
        }
        $o = $id ? $t['modelo']::findOrFail($id) : new $t['modelo'];
        $o->fill($d)->save();
        Cache::flush();

        return redirect()->route('cadastro', $tipo)->with('ok', 'Gravado.');
    }

    public function excluir(string $tipo, int $id)
    {
        $t = $this->tipo($tipo);
        $o = $t['modelo']::findOrFail($id);
        if ($tipo === 'autores' && $o->obras()->exists() || $tipo === 'editoras' && $o->obras()->exists()) {
            return back()->with('erro', 'Há obras ligadas a este registro.');
        }
        $o->delete();
        Cache::flush();

        return redirect()->route('cadastro', $tipo)->with('ok', 'Excluído.');
    }
}
