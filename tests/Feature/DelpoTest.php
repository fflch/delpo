<?php

namespace Tests\Feature;

use App\Models\Acepcao;
use App\Models\Historico;
use App\Models\Lema;
use App\Models\Moagem;
use App\Models\Obra;
use App\Models\Pagina;
use App\Models\User;
use App\Models\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DelpoTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(int $nivel): User
    {
        $u = User::factory()->create();
        $u->forceFill(['nivel' => $nivel])->save();

        return $u;
    }

    private function obra(array $mais = []): Obra
    {
        $this->actingAs($this->usuario(3))->post(route('obra.gravar'), $mais + ['titulo' => 'Carta de teste', 'data_txt' => '15/05/1712', 'autores' => "Maria de Tal (?)\nMaria de Tal",
            'editoras' => 'Officina Nova | Lisboa', 'texto' => "El Rey mandou vir a pharmacia.\nElles fizeraõ a casa nova.", 'texto_publico' => 1, 'inserido_por' => 'Fulana'])->assertSessionHasNoErrors()->assertRedirect();

        return Obra::latest('id')->firstOrFail();
    }

    private function ficha(Obra $o, array $mais = [])
    {
        return $this->post(route('ficha.gravar'), $mais + ['forma' => 'fizeraõ', 'contexto_id' => $o->contextos()->where('conteudo', 'like', '%casa%')->value('id'), 'tipo' => 'palavra', 'lema_novo' => 'fazer',
            'definicao' => 'Produzir.', 'etimologia' => 'lat facĕre', 'classe_morf' => 'Verbo', 'flexao_forma' => 'fizeram', 'colaborador' => 'Fulana']);
    }

    #[DataProvider('publicas')]
    public function test_consulta_e_publica(string $url): void
    {
        $this->get($url)->assertOk();
    }

    public static function publicas(): array
    {
        return array_map(fn ($u) => [$u], ['/', '/busca?q=casa', '/busca-avancada?q=*eiro', '/sugestoes?q=ca', '/indice/A', '/origens', '/afixos', '/classes', '/abreviaturas', '/estatisticas', '/obras', '/moedor', '/ngram?q=casa',
            '/metaplasmador', '/ortografia?q=pharmacia', '/concordanciador?q=casa', '/moagens', '/produtividade', '/ajuda', '/glossario']);
    }

    public function test_insercao_exige_login_e_nivel(): void
    {
        $this->get(route('obra.criar'))->assertRedirect();
        $this->post(route('obra.gravar'), ['titulo' => 'x', 'data_txt' => '1700'])->assertRedirect();
        $this->actingAs($this->usuario(2))->get(route('obra.criar'))->assertForbidden();
        $this->post(route('obra.gravar'), ['titulo' => 'x', 'data_txt' => '1700'])->assertForbidden();
        $this->assertSame(0, Obra::count());
        $this->actingAs($this->usuario(3))->get(route('obra.criar'))->assertOk();
        $this->get(route('usuarios'))->assertForbidden();
        $this->get(route('exportar', 'lemas'))->assertForbidden();
    }

    public function test_obra_ficha_e_verbete(): void
    {
        $o = $this->obra();
        $this->assertSame('1712-05-15', $o->data);
        $this->assertSame(2, $o->contextos()->count());
        $this->assertSame(1, DB::table('obra_autor')->where('obra_id', $o->id)->count());
        $this->get(route('ficha', ['contexto' => $o->contextos()->first()->id, 'forma' => 'pharmacia']))->assertOk();
        $this->ficha($o)->assertSessionHasNoErrors()->assertRedirect();

        $l = Lema::where('lema', 'fazer')->firstOrFail();
        $this->assertSame('1712-05-15', $l->data_min);
        $this->assertSame('latim', $l->acepcoes()->first()->origem);
        auth()->logout();
        $this->get(route('verbete', $l))->assertOk()->assertSee('15/05/1712')->assertSee('fizeraõ');
        $this->get(route('verbete.json', $l))->assertOk()->assertJsonFragment(['lema' => 'fazer']);
        $this->get(route('busca', ['q' => 'fizeraõ']))->assertRedirect(route('verbete', $l));
        $this->get(route('obra.texto', $o))->assertOk()->assertSee('pharmacia');
        $this->get(route('concordanciador', ['q' => 'casa']))->assertOk()->assertSee('Carta de teste');
    }

    public function test_retrodatacao_recua_a_data_do_lema(): void
    {
        $this->ficha($this->obra());
        $velha = $this->obra(['titulo' => 'Mais antiga', 'data_txt' => '1601']);
        $l = Lema::where('lema', 'fazer')->firstOrFail();
        $this->ficha($velha, ['lema_id' => $l->id, 'acepcao_id' => $l->acepcoes()->first()->id])->assertSessionHasNoErrors();
        $this->assertSame('1601-12-31', $l->fresh()->data_min);
        $this->assertSame(1, $l->acepcoes()->count());
    }

    public function test_moedor_sugere_e_ficha_resolve_o_item(): void
    {
        $this->obra(['data_txt' => '1800']);
        $this->ficha(Obra::first());
        $this->obra(['titulo' => 'Antiga', 'data_txt' => '1650', 'moer' => 1]);
        $m = Moagem::latest('id')->firstOrFail();
        $i = $m->itens()->where('forma', 'like', 'fizera%')->firstOrFail();
        $this->get(route('moagem', [$m, 'classe' => $i->classificacao]))->assertOk()->assertSee('fizera');
        $this->ficha($m->obra, ['item' => $i->id])->assertRedirect();
        $this->assertFalse((bool) $i->fresh()->pendente);
    }

    public function test_editar_acepcao_guarda_historico(): void
    {
        $this->ficha($this->obra());
        $a = Acepcao::firstOrFail();
        $this->get(route('acepcao', $a))->assertOk();
        $this->put(route('acepcao.salvar', $a), ['ordem' => 1, 'definicao' => 'Criar.', 'etimologia' => 'lat facĕre', 'classe_morf' => 'Verbo'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Criar.', $a->fresh()->definicao);
        $this->assertSame('Produzir.', $a->revisoes()->first()->definicao);
        $this->delete(route('acepcao.excluir', $a))->assertForbidden();
    }

    public function test_corrigir_variante_muda_o_lema_e_as_datas(): void
    {
        $this->ficha($this->obra());
        $v = Variante::firstOrFail();
        $this->get(route('variante', $v))->assertOk();
        $this->put(route('variante.salvar', $v), ['lema' => 'refazer'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertNull(Lema::where('lema', 'fazer')->first()->data_min);
        $this->assertSame('1712-05-15', Lema::where('lema', 'refazer')->first()->data_min);
    }

    public function test_abreviatura_e_palavra_sem_texto_no_corpus(): void
    {
        $o = $this->obra(['texto' => '']);
        $this->post(route('ficha.gravar'), ['forma' => 'q.', 'obra_id' => $o->id, 'contexto' => 'Digo q. vierão.', 'tipo' => 'abreviatura', 'hemilema_desdobramento' => 'que', 'colaborador' => 'Fulana'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('hemilemas', ['abreviatura' => 'q', 'desdobramento' => 'que', 'n_atestacoes' => 1]);
    }

    public function test_texto_reservado(): void
    {
        $o = $this->obra(['texto_publico' => 0]);
        auth()->logout();
        $this->get(route('obra', $o))->assertOk()->assertDontSee('mandou vir');
        $this->assertNotSame(200, $this->get(route('obra.texto', $o))->status());
        $this->actingAs($this->usuario(2))->get(route('obra.texto', $o))->assertOk();
    }

    public function test_area_de_trabalho_e_cadastros(): void
    {
        $this->ficha($this->obra());
        $this->actingAs($this->usuario(5));
        foreach (['trabalho', 'usuarios', 'pendencias'] as $x) {
            $this->get(route($x))->assertOk();
        }
        foreach (['variantes', 'soltas', 'atestacoes', 'acepcoes'] as $x) {
            $this->get(route('pendencias', ['tipo' => $x]))->assertOk();
        }
        foreach (['origens', 'abreviaturas', 'autores', 'editoras', 'semanticas', 'generos', 'listas'] as $x) {
            $this->get(route('cadastro', $x))->assertOk();
            $this->get(route('cadastro.novo', $x))->assertOk();
        }
        foreach (['lemas', 'atestacoes', 'obras'] as $x) {
            $this->assertNotEmpty($this->get(route('exportar', $x))->assertOk()->streamedContent());
        }
        $this->get(route('obra.editar', Obra::first()))->assertOk();
        $u = $this->usuario(1);
        $this->put(route('usuarios.atualizar', $u), ['nivel' => 3])->assertRedirect();
        $this->assertSame(3, $u->fresh()->nivel());
    }

    public function test_acepcao_sem_lema_aparece_nas_pendencias_e_recebe_lema(): void
    {
        $a = Acepcao::create(['definicao' => 'Na posição inferior.', 'ordem' => 1, 'confianca' => 'baixa']);
        $this->actingAs($this->usuario(3))->get(route('pendencias', ['tipo' => 'acepcoes']))->assertOk()->assertSee('Na posição inferior.');
        $this->get(route('acepcao', $a))->assertOk();
        $this->put(route('acepcao.salvar', $a), ['ordem' => 1, 'definicao' => 'Na posição inferior.', 'lema_destino' => 'abaixo'])->assertSessionHasNoErrors();
        $this->assertSame('abaixo', $a->fresh()->lema->lema);
    }

    public function test_visitante_so_envia_formulario_ao_moedor(): void
    {
        $abertas = collect(app('router')->getRoutes())
            ->filter(fn ($r) => array_diff($r->methods(), ['GET', 'HEAD']) && ! collect($r->gatherMiddleware())->contains(fn ($m) => str_starts_with((string) $m, 'nivel:')))
            ->map->uri()->sort()->values()->all();
        $this->assertSame(['logout', 'moedor'], $abertas);
    }

    public function test_gestor_de_paginas(): void
    {
        $d = ['titulo' => 'Nova Página de Ação', 'grupo' => 'sobre', 'conteudo' => '<h2>Seção</h2><p onclick="x()">Olá</p><script>x</script>', 'publicada' => 1];
        $this->actingAs($this->usuario(3))->post(route('paginas.gravar'), $d)->assertForbidden();
        $this->actingAs($this->usuario(4))->get(route('paginas.criar'))->assertOk();
        $this->post(route('paginas.gravar'), $d)->assertSessionHasNoErrors()->assertRedirect(route('pagina', 'nova-pagina-de-acao'));
        $p = Pagina::firstOrFail();
        $this->get(route('pagina', $p->slug))->assertOk()->assertSee('Editar esta página')->assertSee('Olá')->assertDontSee('onclick="x', false)->assertDontSee('<script>x', false);
        // mesmo título: endereço repetido é recusado
        $this->post(route('paginas.gravar'), $d)->assertSessionHasErrors('slug');

        // editar guarda a versão anterior, que pode ser reaberta
        $this->put(route('paginas.atualizar', $p), ['titulo' => 'Outra', 'slug' => $p->slug, 'grupo' => 'sobre', 'conteudo' => '<p>Mudou</p>', 'publicada' => 1])->assertSessionHasNoErrors();
        $v = $p->versoes()->firstOrFail();
        $this->assertStringContainsString('Olá', $v->conteudo);
        $this->get(route('paginas.editar', [$p, 'versao' => $v->id]))->assertOk()->assertSee('Olá');

        // ordem do menu
        $this->post(route('paginas.gravar'), ['titulo' => 'Segunda', 'grupo' => 'sobre', 'publicada' => 1]);
        $this->post(route('paginas.mover', Pagina::where('slug', 'segunda')->first()), ['para' => 'cima'])->assertRedirect();
        $this->assertSame(['Segunda', 'Outra'], Pagina::menu()['sobre']->pluck('titulo')->all());
        $this->get(route('paginas'))->assertOk();

        // rascunho: moderador vê, visitante não
        $this->put(route('paginas.atualizar', $p), ['titulo' => 'Outra', 'slug' => $p->slug, 'grupo' => 'sobre', 'conteudo' => '<p>Mudou</p>']);
        $this->get(route('pagina', $p->slug))->assertOk();
        auth()->logout();
        $this->get(route('pagina', $p->slug))->assertNotFound();
        $this->get(route('pagina'))->assertOk()->assertSee('Segunda')->assertDontSee('Editar esta página');
        $this->actingAs($this->usuario(4))->delete(route('paginas.excluir', $p))->assertRedirect();
        $this->assertModelMissing($p);
    }

    public function test_historico_registra_o_que_foi_inserido_alterado_e_apagado(): void
    {
        $o = $this->obra();
        $this->ficha($o);
        $l = Lema::where('lema', 'fazer')->firstOrFail();
        $tem = fn (array $x) => $this->assertDatabaseHas('historico', $x);
        foreach (['obra' => 'Carta de teste', 'lema' => 'fazer', 'variante' => 'fizeraõ', 'acepcao' => 'fazer, acepção 1', 'atestacao' => 'fizeraõ em Carta de teste'] as $t => $n) {
            $tem(['acao' => 'inseriu', 'tipo' => $t, 'titulo' => $n, 'autor' => auth()->user()->name]);
        }
        $texto = Historico::where('tipo', 'obra')->get()->first(fn ($h) => isset($h->depois['texto']));
        $this->assertStringContainsString('pharmacia', $texto->depois['texto']);
        $this->assertStringContainsString('Maria de Tal', $texto->depois['autores']);

        $a = $l->acepcoes()->first();
        $this->put(route('acepcao.salvar', $a), ['ordem' => 1, 'definicao' => 'Criar.', 'etimologia' => 'lat facĕre', 'classe_morf' => 'Verbo']);
        $h = Historico::where('acao', 'alterou')->where('tipo', 'acepcao')->firstOrFail();
        $this->assertSame(['Produzir.', 'Criar.'], [$h->antes['definição'], $h->depois['definição']]);
        $this->assertArrayNotHasKey('etimologia', $h->depois);

        $this->actingAs($this->usuario(4))->delete(route('acepcao.excluir', $a));
        $tem(['acao' => 'apagou', 'tipo' => 'acepcao', 'lema_id' => $l->id]);
        $this->get(route('historico'))->assertOk()->assertSee('Apagou')->assertSee('Criar.');
        $this->get(route('historico', ['lema' => $l->id, 'acao' => 'alterou']))->assertOk()->assertSee('1 registro');
        $this->get(route('historico.ver', $h))->assertOk()->assertSee('Produzir.');

        // sem texto datado, a obra apagada deixa o texto inteiro no histórico
        $x = $this->obra(['titulo' => 'Some']);
        $this->actingAs($this->usuario(4))->delete(route('obra.excluir', $x));
        $this->assertTrue(Historico::where('acao', 'apagou')->where('titulo', 'Some')->get()->contains(fn ($h) => str_contains($h->antes['texto'] ?? '', 'pharmacia')));
    }

    public function test_historico_e_restrito_e_nao_guarda_dados_pessoais(): void
    {
        $this->get(route('historico'))->assertRedirect();
        $this->actingAs($this->usuario(2))->get(route('historico'))->assertForbidden();
        $u = $this->usuario(1);
        $this->actingAs($this->usuario(5))->put(route('usuarios.atualizar', $u), ['nivel' => 3]);
        $h = Historico::where('tipo', 'usuario')->where('registro_id', $u->id)->latest('id')->firstOrFail();
        $this->assertSame(['nível' => 'Pesquisador'], $h->depois);
        $this->assertSame(0, Historico::where('depois', 'like', '%'.$u->email.'%')->orWhere('depois', 'like', '%password%')->count());
        $this->get(route('historico'))->assertSee($u->name);
        $this->actingAs($this->usuario(3))->get(route('historico.ver', $h))->assertForbidden();
        $this->get(route('historico', ['tipo' => 'usuario']))->assertOk()->assertSee('0 registros');
    }
}
