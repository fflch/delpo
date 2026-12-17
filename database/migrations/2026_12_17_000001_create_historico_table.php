<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Registro de tudo o que foi inserido, alterado ou apagado pela equipe. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historico', function (Blueprint $t) {
            $t->id();
            // sem chaves estrangeiras: o registro sobrevive ao que foi apagado
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('autor', 150)->index();
            $t->string('acao', 10)->comment('inseriu, alterou ou apagou');
            $t->string('tipo', 30);
            $t->unsignedBigInteger('registro_id')->nullable();
            $t->string('titulo', 250)->nullable()->index();
            $t->unsignedBigInteger('lema_id')->nullable()->index();
            $t->longText('antes')->nullable()->comment('JSON');
            $t->longText('depois')->nullable()->comment('JSON');
            $t->timestamp('created_at')->nullable()->index();
            $t->index(['tipo', 'registro_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historico');
    }
};
