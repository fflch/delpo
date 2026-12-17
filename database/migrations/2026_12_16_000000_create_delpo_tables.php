<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Modelo de dados do DELPo.
 *
 *   lema → acepção → flexão → variante → atestação (ocorrência datada num contexto de uma obra)
 *
 * Nomes do sistema antigo: metalema = lemas, acepcao = acepcoes, flexao = flexoes,
 * variante = variantes, ocorrencia + datacao = atestacoes.
 * hiperlema = acepções que apontam para a mesma acepção principal.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Formas antigas distinguem acentos e til: precisam de comparação exata.
        $bin = DB::getDriverName() === 'sqlite' ? 'binary' : 'utf8mb4_bin';

        Schema::table('users', function (Blueprint $t) {
            $t->unsignedTinyInteger('nivel')->default(1)->comment('1 registrado … 5 administrador');
        });

        // ---------- obras e bibliografia ----------
        Schema::create('cidades', function (Blueprint $t) {
            $t->id();
            $t->string('nome', 200);
        });

        Schema::create('editoras', function (Blueprint $t) {
            $t->id();
            $t->string('nome', 200)->index();
            $t->foreignId('cidade_id')->nullable()->constrained('cidades')->nullOnDelete();
        });

        Schema::create('autores', function (Blueprint $t) {
            $t->id();
            $t->string('alcunha', 200)->index()->comment('nome pelo qual é conhecido');
            $t->string('nome', 200)->nullable()->comment('nome completo');
            $t->string('pseudonimo', 100)->nullable();
            $t->string('nascimento', 50)->nullable();
            $t->string('morte', 50)->nullable();
            $t->foreignId('cidade_id')->nullable()->constrained('cidades')->nullOnDelete();
            $t->text('biografia')->nullable();
        });

        Schema::create('obras', function (Blueprint $t) {
            $t->id();
            $t->string('titulo', 300)->index();
            $t->date('data')->nullable()->index()->comment('data do texto, usada nas datações');
            $t->string('data_real', 50)->nullable()->comment('data como aparece na fonte');
            $t->string('publicacao_titulo', 300)->nullable();
            $t->date('publicacao_data')->nullable();
            $t->string('publicacao_data_real', 50)->nullable();
            $t->string('local_texto', 500)->nullable();
            $t->string('localizacao', 500)->nullable()->comment('link ou local onde o documento está');
            $t->string('edicao_numero', 100)->nullable();
            $t->string('edicao_volume', 100)->nullable();
            $t->string('edicao_tipo', 100)->nullable();
            $t->string('cota', 100)->nullable();
            $t->string('universo_discursivo', 100)->nullable()->index();
            $t->string('genero', 100)->nullable()->index();
            $t->string('suporte', 100)->nullable();
            $t->string('concedente', 100)->nullable();
            $t->text('comentarios')->nullable();
            $t->string('digitado_por', 200)->nullable();
            $t->string('revisado_por', 200)->nullable();
            $t->string('inserido_por', 200)->nullable()->comment('quem colocou o material no corpus');
            $t->boolean('texto_publico')->default(true)->comment('desmarque para esconder o texto integral de quem não tem login autorizado');
            $t->unsignedInteger('n_contextos')->default(0);
            $t->unsignedInteger('n_palavras')->default(0);
            $t->timestamps();
        });

        Schema::create('obra_autor', function (Blueprint $t) {
            $t->id();
            $t->foreignId('obra_id')->constrained('obras')->cascadeOnDelete();
            $t->foreignId('autor_id')->constrained('autores')->cascadeOnDelete();
            $t->string('tipo', 20)->default('intelectual')->comment('intelectual, material, organizador, impressor');
            $t->boolean('incerteza')->default(false);
        });

        Schema::create('obra_editora', function (Blueprint $t) {
            $t->id();
            $t->foreignId('obra_id')->constrained('obras')->cascadeOnDelete();
            $t->foreignId('editora_id')->constrained('editoras')->cascadeOnDelete();
        });

        // ---------- corpus ----------
        Schema::create('contextos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('obra_id')->constrained('obras')->cascadeOnDelete();
            $t->unsignedInteger('ordem')->default(0);
            $t->text('conteudo');
        });

        Schema::create('tokens', function (Blueprint $t) use ($bin) {
            $t->id();
            $t->foreignId('contexto_id')->constrained('contextos')->cascadeOnDelete();
            $t->unsignedBigInteger('obra_id');
            $t->unsignedSmallInteger('posicao')->comment('nº da palavra dentro do contexto');
            $t->string('forma', 60)->collation($bin)->comment('palavra em minúsculas, como está no texto');
            $t->index(['forma', 'obra_id']);
            $t->index('obra_id');
        });

        // ---------- dicionário ----------
        Schema::create('lemas', function (Blueprint $t) use ($bin) {
            $t->id();
            $t->string('lema', 120)->collation($bin)->index();
            $t->string('busca', 120)->index()->comment('minúsculas e sem acento');
            $t->string('esqueleto', 120)->index()->comment('grafia neutralizada: pharmacia = farmácia');
            $t->string('inicial', 2)->index();
            $t->date('data_min')->nullable()->index()->comment('terminus a quo');
            $t->date('data_max')->nullable()->comment('última atestação no corpus');
            $t->boolean('provisorio')->default(false)->index()->comment('tem etimologia, mas ainda não tem ficha/atestação');
            $t->boolean('homonimo')->default(false);
            $t->unsignedSmallInteger('n_acepcoes')->default(0);
            $t->unsignedInteger('n_atestacoes')->default(0)->index();
            $t->timestamps();
        });

        Schema::create('acepcoes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lema_id')->nullable()->comment('nulo: a migração não achou o lema')->constrained('lemas')->cascadeOnDelete();
            $t->foreignId('principal_id')->nullable()->comment('hiperlema: acepção principal do grupo')->constrained('acepcoes')->nullOnDelete();
            $t->boolean('remissao_certa')->default(true);
            $t->unsignedSmallInteger('ordem')->default(1);
            $t->text('etimologia')->nullable();
            $t->string('processo', 60)->nullable()->index()->comment('processo de formação, extraído da etimologia');
            $t->string('origem', 60)->nullable()->index()->comment('língua de origem, extraída da etimologia');
            $t->string('etimo', 190)->nullable()->index()->comment('primeiro étimo citado');
            $t->string('grau', 8)->nullable()->comment('grau de certeza da etimologia, 1 a 5');
            $t->text('definicao')->nullable();
            $t->string('classe_morf', 120)->nullable()->index();
            $t->string('classe_sem', 120)->nullable()->index();
            $t->string('assinatura', 128)->nullable();
            $t->string('colaborador', 200)->nullable();
            $t->boolean('provisorio')->default(false)->index();
            $t->string('confianca', 10)->nullable()->comment('vínculo refeito na migração: alta, media, baixa. Nulo: criado no sistema novo ou conferido');
            $t->timestamps();
        });

        // Partes citadas na etimologia ("der de abacaxi+eiro" → abacaxi, eiro).
        // Permite ir da base aos derivados e estudar a produtividade dos afixos.
        Schema::create('elementos', function (Blueprint $t) use ($bin) {
            $t->id();
            $t->foreignId('acepcao_id')->constrained('acepcoes')->cascadeOnDelete();
            $t->unsignedTinyInteger('ordem');
            $t->string('elemento', 100)->collation($bin);
            $t->string('tipo', 10)->comment('base, prefixo, sufixo, ligacao');
            $t->string('lingua', 60)->nullable();
            $t->foreignId('lema_id')->nullable()->comment('lema português correspondente à base')->constrained('lemas')->nullOnDelete();
            $t->index(['tipo', 'elemento']);
            $t->index(['elemento', 'lingua']);
        });

        Schema::create('acepcao_revisoes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('acepcao_id')->constrained('acepcoes')->cascadeOnDelete();
            $t->text('etimologia')->nullable();
            $t->text('definicao')->nullable();
            $t->string('classe_morf', 120)->nullable();
            $t->string('classe_sem', 120)->nullable();
            $t->string('assinatura', 128)->nullable();
            $t->string('colaborador', 200)->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('flexoes', function (Blueprint $t) use ($bin) {
            $t->id();
            $t->foreignId('lema_id')->constrained('lemas')->cascadeOnDelete();
            $t->foreignId('acepcao_id')->nullable()->constrained('acepcoes')->nullOnDelete();
            $t->string('forma', 120)->collation($bin)->nullable()->comment('grafia atual');
            $t->string('classificacao', 250)->nullable();
            $t->integer('ordem')->default(0);
            $t->text('etimologia')->nullable();
            $t->string('assinatura', 128)->nullable();
            $t->timestamps();
        });

        Schema::create('variantes', function (Blueprint $t) use ($bin) {
            $t->id();
            $t->foreignId('lema_id')->nullable()->constrained('lemas')->cascadeOnDelete();
            $t->foreignId('acepcao_id')->nullable()->constrained('acepcoes')->nullOnDelete();
            $t->foreignId('flexao_id')->nullable()->constrained('flexoes')->nullOnDelete();
            $t->string('forma', 120)->collation($bin)->index();
            $t->string('busca', 120)->index();
            $t->string('esqueleto', 120)->index();
            $t->date('data_min')->nullable()->index();
            $t->string('confianca', 10)->nullable()->index();
            $t->timestamps();
        });

        Schema::create('hemilemas', function (Blueprint $t) use ($bin) {
            $t->id();
            $t->string('abreviatura', 60)->collation($bin)->index();
            $t->string('desdobramento', 190)->nullable();
            $t->string('nota', 250)->nullable();
            $t->string('fonte', 40)->default('corpus')->comment('corpus ou lista');
            $t->unsignedInteger('n_atestacoes')->default(0);
        });

        Schema::create('atestacoes', function (Blueprint $t) use ($bin) {
            $t->id();
            $t->foreignId('variante_id')->nullable()->constrained('variantes')->cascadeOnDelete();
            $t->foreignId('hemilema_id')->nullable()->constrained('hemilemas')->nullOnDelete();
            $t->foreignId('contexto_id')->constrained('contextos')->cascadeOnDelete();
            $t->foreignId('obra_id')->constrained('obras')->cascadeOnDelete();
            $t->string('forma', 120)->collation($bin)->index();
            $t->date('data')->nullable()->index();
            $t->string('colaborador', 200)->nullable()->comment('quem fez a datação');
            $t->timestamp('registrada_em')->nullable();
        });

        Schema::create('ultralemas', function (Blueprint $t) {
            $t->id();
            $t->string('ultralema', 120)->index();
            $t->string('lingua', 60)->nullable()->index();
            $t->boolean('remota')->default(false)->comment('origem remota, reconstruída');
            $t->foreignId('remota_id')->nullable()->constrained('ultralemas')->nullOnDelete();
            $t->text('comentario')->nullable();
            $t->string('assinatura', 200)->nullable();
            $t->string('colaborador', 200)->nullable();
            $t->timestamps();
        });

        Schema::create('acepcao_ultralema', function (Blueprint $t) {
            $t->id();
            $t->foreignId('acepcao_id')->constrained('acepcoes')->cascadeOnDelete();
            $t->foreignId('ultralema_id')->constrained('ultralemas')->cascadeOnDelete();
            $t->unique(['acepcao_id', 'ultralema_id']);
        });

        // ---------- Moedor ----------
        Schema::create('moagens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('obra_id')->constrained('obras')->cascadeOnDelete();
            $t->string('colaborador', 200)->nullable();
            $t->boolean('legado')->default(false);
            $t->timestamps();
        });

        Schema::create('moagem_itens', function (Blueprint $t) use ($bin) {
            $t->id();
            $t->foreignId('moagem_id')->constrained('moagens')->cascadeOnDelete();
            $t->unsignedTinyInteger('classificacao')->index();
            $t->string('forma', 120)->collation($bin);
            $t->string('lemas', 500)->nullable()->comment('lemas possíveis, separados por espaço');
            $t->date('taq')->nullable();
            $t->unsignedInteger('n_ocorrencias')->default(0);
            $t->boolean('pendente')->default(true);
            $t->index(['moagem_id', 'classificacao', 'pendente']);
        });

        Schema::create('moagem_ocorrencias', function (Blueprint $t) {
            $t->id();
            $t->foreignId('moagem_item_id')->constrained('moagem_itens')->cascadeOnDelete();
            $t->unsignedBigInteger('contexto_id')->index();
            $t->string('forma', 120)->nullable();
        });

        // ---------- listas de apoio ----------
        Schema::create('formas', function (Blueprint $t) use ($bin) {
            $t->id();
            $t->string('lema', 60)->collation($bin)->index();
            $t->string('forma', 60)->collation($bin)->index();
            $t->string('esqueleto', 60)->collation($bin)->index();
        });

        Schema::create('lista_itens', function (Blueprint $t) use ($bin) {
            $t->id();
            $t->string('lista', 30)->comment('antroponimos, toponimos, afixos, homonimos, algarismos');
            $t->string('item', 120)->collation($bin);
            $t->string('valor', 250)->nullable();
            $t->index(['lista', 'item']);
        });

        Schema::create('classes_semanticas', function (Blueprint $t) {
            $t->id();
            $t->string('codigo', 10)->nullable()->index();
            $t->string('nome', 150)->index();
            $t->string('grupo', 60)->nullable();
            $t->text('definicao')->nullable();
            $t->text('especificos')->nullable();
            $t->unsignedInteger('n_acepcoes')->default(0);
        });

        Schema::create('generos', function (Blueprint $t) {
            $t->id();
            $t->string('dominio', 100)->nullable();
            $t->string('universo', 120)->index();
            $t->string('genero', 150)->index();
        });

        // ---------- site ----------
        Schema::create('paginas', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 60)->unique();
            $t->string('titulo', 150);
            $t->string('grupo', 30)->default('sobre');
            $t->unsignedSmallInteger('ordem')->default(0);
            $t->longText('conteudo')->nullable();
            $t->longText('conteudo_en')->nullable();
            $t->boolean('publicada')->default(true);
            $t->string('atualizado_por', 100)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['paginas', 'generos', 'classes_semanticas', 'lista_itens', 'formas',
            'moagem_ocorrencias', 'moagem_itens', 'moagens', 'acepcao_ultralema', 'ultralemas', 'atestacoes',
            'hemilemas', 'variantes', 'flexoes', 'acepcao_revisoes', 'elementos', 'acepcoes', 'lemas', 'tokens', 'contextos',
            'obra_editora', 'obra_autor', 'obras', 'autores', 'editoras', 'cidades'] as $tabela) {
            Schema::dropIfExists($tabela);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('nivel'));
    }
};
