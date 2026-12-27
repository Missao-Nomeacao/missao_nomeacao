<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conciliacao_editais', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 60)->unique();
            $table->longText('dados');
            $table->timestamps();
        });

        Schema::create('conciliacao_resultados', function (Blueprint $table) {
            $table->id();
            $table->string('tentativa', 60)->unique();
            $table->string('nome', 120);
            $table->string('concurso_atual');
            $table->text('concursos_novos');
            $table->string('resultado');
            $table->longText('relatorio');
            $table->longText('respostas');
            $table->string('avaliacao', 10)->nullable();
            $table->text('comentario')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conciliacao_resultados');
        Schema::dropIfExists('conciliacao_editais');
    }
};
