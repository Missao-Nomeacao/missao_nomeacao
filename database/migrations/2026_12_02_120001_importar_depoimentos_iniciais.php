<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// Cadastra uma única vez os depoimentos que já estavam no site
// (imagens e textos em database/depoimentos-iniciais). Depois disso,
// tudo é gerenciado em /admin/depoimentos.
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests() || DB::table('depoimentos')->exists()) {
            return;
        }

        $pasta = database_path('depoimentos-iniciais');
        $lista = json_decode((string) @file_get_contents($pasta.'/depoimentos.json'), true);

        if (! is_array($lista)) {
            return;
        }

        $agora = now();

        foreach ($lista as $item) {
            $origem = $pasta.'/'.$item['arquivo'];

            if (! is_file($origem)) {
                continue;
            }

            $destino = 'depoimentos/'.$item['arquivo'];
            Storage::disk('public')->put($destino, file_get_contents($origem));

            DB::table('depoimentos')->insert([
                'imagem_path' => $destino,
                'lugar' => $item['lugar'],
                'ordem' => (int) $item['ordem'],
                'tipo' => $item['tipo'] === 'foto' ? 'foto' : 'print',
                'frase' => $item['frase'],
                'legenda' => $item['legenda'] ?? null,
                'exibir_no_site' => true,
                'created_at' => $agora,
                'updated_at' => $agora,
            ]);
        }
    }

    public function down(): void
    {
        // Os depoimentos passam a ser dados do admin; não são apagados no rollback.
    }
};
