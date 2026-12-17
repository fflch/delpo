<?php

use App\Http\Controllers\CadastroController;
use App\Http\Controllers\DicionarioController;
use App\Http\Controllers\FerramentasController;
use App\Http\Controllers\FichaController;
use App\Http\Controllers\HistoricoController;
use App\Http\Controllers\ObraController;
use App\Http\Controllers\PaginaController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\TrabalhoController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

// As rotas de login, callback e logout vêm da biblioteca uspdev/senhaunica-socialite.

Route::get('/', [SiteController::class, 'inicio'])->name('inicio');

// Dicionário
Route::controller(DicionarioController::class)->group(function () {
    Route::get('busca', 'busca')->name('busca');
    Route::get('busca-avancada', 'avancada')->name('busca.avancada');
    Route::get('sugestoes', 'sugestoes')->name('sugestoes')->middleware('throttle:240,1');
    Route::get('verbete/aleatorio', 'aleatorio')->name('verbete.aleatorio');
    Route::get('verbete/{lema}', 'verbete')->name('verbete')->whereNumber('lema');
    Route::get('verbete/{lema}.json', 'json')->name('verbete.json')->whereNumber('lema')->middleware('throttle:60,1');
    Route::get('indice/{letra?}', 'indice')->name('indice');
    Route::get('origens', 'origens')->name('origens');
    Route::get('origens/{ultralema}', 'ultralema')->name('ultralema')->whereNumber('ultralema');
    Route::get('afixos', 'afixos')->name('afixos');
    Route::get('classes', 'classes')->name('classes');
    Route::get('abreviaturas', 'abreviaturas')->name('abreviaturas');
    Route::get('estatisticas', 'estatisticas')->name('estatisticas');
});

// Corpus
Route::get('obras', [ObraController::class, 'index'])->name('obras');
Route::get('obras/{obra}', [ObraController::class, 'show'])->name('obra')->whereNumber('obra');
Route::get('obras/{obra}/texto', [ObraController::class, 'texto'])->name('obra.texto')->whereNumber('obra');

// Ferramentas abertas
Route::controller(FerramentasController::class)->group(function () {
    Route::get('moedor', 'moedor')->name('moedor');
    Route::post('moedor', 'moer')->name('moedor.moer')->middleware('throttle:20,1');
    Route::get('ngram', 'ngram')->name('ngram')->middleware('throttle:60,1');
    Route::get('metaplasmador', 'metaplasmador')->name('metaplasmador');
    Route::get('ortografia', 'ortografia')->name('ortografia')->middleware('throttle:60,1');
    Route::get('concordanciador', 'concordanciador')->name('concordanciador')->middleware('throttle:60,1');
});

// Resultados do Moedor e do trabalho da equipe: consulta aberta
Route::controller(TrabalhoController::class)->group(function () {
    Route::get('moagens', 'moagens')->name('moagens');
    Route::get('moagens/{moagem}', 'moagem')->name('moagem')->whereNumber('moagem');
    Route::get('moagens/itens/{item}', 'item')->name('moagem.item')->whereNumber('item');
    Route::get('produtividade', 'produtividade')->name('produtividade');
});

// Páginas
Route::controller(SiteController::class)->group(function () {
    Route::get('ajuda', 'ajuda')->name('ajuda');
    Route::get('glossario', 'glossario')->name('glossario');
    Route::get('sobre/{slug?}', 'pagina')->name('pagina');
});

// Registro de mudanças: só a equipe
Route::middleware('nivel:3')->group(function () {
    Route::get('historico', [HistoricoController::class, 'index'])->name('historico');
    Route::get('historico/{historico}', [HistoricoController::class, 'show'])->name('historico.ver')->whereNumber('historico');
});

// Inserção e edição de dados: só com login e nível de pesquisador
Route::prefix('trabalho')->middleware('nivel:3')->group(function () {
    Route::controller(TrabalhoController::class)->group(function () {
        Route::get('/', 'painel')->name('trabalho');
        Route::post('obras/{obra}/moer', 'moer')->name('obra.moer');
        Route::post('moagens/itens/{item}', 'resolver')->name('moagem.resolver');
        Route::get('pendencias', 'pendencias')->name('pendencias');
        Route::delete('moagens/{moagem}', 'excluirMoagem')->name('moagem.excluir')->middleware('nivel:4');
        Route::get('exportar/{o}', 'exportar')->name('exportar')->middleware('nivel:5');
    });
    Route::controller(FichaController::class)->group(function () {
        Route::get('ficha', 'nova')->name('ficha');
        Route::post('ficha', 'gravar')->name('ficha.gravar');
        Route::get('lemas/{lema}/partes', 'partes')->name('lema.partes');
        Route::put('lemas/{lema}', 'lema')->name('lema.atualizar');
        Route::delete('lemas/{lema}', 'excluirLema')->name('lema.excluir')->middleware('nivel:4');
        Route::get('acepcoes/{acepcao}', 'acepcao')->name('acepcao');
        Route::put('acepcoes/{acepcao}', 'salvarAcepcao')->name('acepcao.salvar');
        Route::delete('acepcoes/{acepcao}', 'excluirAcepcao')->name('acepcao.excluir')->middleware('nivel:4');
        Route::get('variantes/{variante}', 'variante')->name('variante');
        Route::put('variantes/{variante}', 'salvarVariante')->name('variante.salvar');
        Route::post('variantes/{variante}/confirmar', 'confirmar')->name('variante.confirmar');
        Route::delete('atestacoes/{atestacao}', 'excluirAtestacao')->name('atestacao.excluir')->middleware('nivel:4');
    });
    Route::controller(ObraController::class)->group(function () {
        Route::get('obras/nova', 'criar')->name('obra.criar');
        Route::post('obras', 'gravar')->name('obra.gravar');
        Route::get('obras/{obra}/editar', 'editar')->name('obra.editar');
        Route::put('obras/{obra}', 'atualizar')->name('obra.atualizar');
        Route::delete('obras/{obra}', 'excluir')->name('obra.excluir')->middleware('nivel:4');
    });
    Route::controller(CadastroController::class)->prefix('cadastros/{tipo}')->group(function () {
        Route::get('/', 'index')->name('cadastro');
        Route::get('novo', 'form')->name('cadastro.novo');
        Route::get('{id}', 'form')->name('cadastro.editar')->whereNumber('id');
        Route::post('/', 'gravar')->name('cadastro.gravar');
        Route::put('{id}', 'gravar')->name('cadastro.atualizar')->whereNumber('id');
        Route::delete('{id}', 'excluir')->name('cadastro.excluir')->whereNumber('id')->middleware('nivel:4');
    });
    Route::controller(PaginaController::class)->prefix('paginas')->middleware('nivel:4')->group(function () {
        Route::get('/', 'index')->name('paginas');
        Route::get('nova', 'criar')->name('paginas.criar');
        Route::post('/', 'gravar')->name('paginas.gravar');
        Route::get('{pagina}', 'editar')->name('paginas.editar')->whereNumber('pagina');
        Route::put('{pagina}', 'gravar')->name('paginas.atualizar')->whereNumber('pagina');
        Route::post('{pagina}/mover', 'mover')->name('paginas.mover')->whereNumber('pagina');
        Route::delete('{pagina}', 'excluir')->name('paginas.excluir')->whereNumber('pagina');
    });
    Route::controller(UsuarioController::class)->middleware('nivel:5')->group(function () {
        Route::get('usuarios', 'index')->name('usuarios');
        Route::post('usuarios', 'gravar')->name('usuarios.gravar');
        Route::put('usuarios/{user}', 'atualizar')->name('usuarios.atualizar');
    });
});
