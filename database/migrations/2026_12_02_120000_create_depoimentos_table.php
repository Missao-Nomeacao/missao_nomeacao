<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('depoimentos', function (Blueprint $table) {
            $table->id();
            $table->string('imagem_path');
            $table->string('lugar', 40)->index();
            $table->unsignedInteger('ordem')->default(0);
            $table->string('tipo', 10)->default('print');
            $table->text('frase');
            $table->string('legenda')->nullable();
            $table->boolean('exibir_no_site')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('depoimentos');
    }
};
