<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Gestor de páginas: histórico de versões e fim do título repetido dentro do texto. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagina_versoes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pagina_id')->constrained('paginas')->cascadeOnDelete();
            $t->string('titulo', 150);
            $t->longText('conteudo')->nullable();
            $t->longText('conteudo_en')->nullable();
            $t->string('autor', 100)->nullable()->comment('quem tinha escrito esta versão');
            $t->timestamp('created_at')->nullable();
        });

        // a página passa a mostrar sempre o campo título; "equipe" começa com um título de seção e fica como está
        foreach (DB::table('paginas')->where('slug', '<>', 'equipe')->get() as $p) {
            $novo = [];
            foreach (['conteudo', 'conteudo_en'] as $c) {
                $tag = $p->slug === 'creditos' ? 'h3' : 'h2';
                $novo[$c] = $p->$c === null ? null : preg_replace_callback("#^\s*<$tag>(.*?)</$tag>\s*(<br>\s*)*#s",
                    fn ($m) => preg_match('/ISSN [\d-]+/', $m[1], $i) ? "<p>{$i[0]}</p>\n" : '', $p->$c);
            }
            DB::table('paginas')->where('id', $p->id)->update($novo);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pagina_versoes');
    }
};
