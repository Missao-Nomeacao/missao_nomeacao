<?php

namespace Tests\Unit;

use App\Models\Depoimento;
use App\Services\Depoimentos\RestauradorImagensDepoimento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RestauradorImagensDepoimentoTest extends TestCase
{
    use RefreshDatabase;

    public function test_restaura_imagem_faltando_a_partir_da_semente(): void
    {
        Storage::fake('public');

        $arquivo = 'depo-5348.jpg';
        $semente = database_path('depoimentos-iniciais/'.$arquivo);
        $this->assertFileExists($semente);

        Depoimento::create([
            'imagem_path' => 'depoimentos/'.$arquivo,
            'lugar' => Depoimento::LUGAR_CARROSSEL,
            'ordem' => 1,
            'tipo' => Depoimento::TIPO_PRINT,
            'frase' => 'Frase de teste.',
            'exibir_no_site' => true,
        ]);

        Storage::disk('public')->assertMissing('depoimentos/'.$arquivo);

        $resultado = (new RestauradorImagensDepoimento)->restaurar();

        $this->assertSame(1, $resultado['restauradas']);
        $this->assertSame(0, $resultado['ja_existiam']);
        Storage::disk('public')->assertExists('depoimentos/'.$arquivo);
        $this->assertSame(
            file_get_contents($semente),
            Storage::disk('public')->get('depoimentos/'.$arquivo),
        );
    }

    public function test_nao_sobrescreve_imagem_que_ja_existe(): void
    {
        Storage::fake('public');

        Storage::disk('public')->put('depoimentos/depo-5348.jpg', 'conteudo-atual');

        Depoimento::create([
            'imagem_path' => 'depoimentos/depo-5348.jpg',
            'lugar' => Depoimento::LUGAR_CARROSSEL,
            'ordem' => 1,
            'tipo' => Depoimento::TIPO_PRINT,
            'frase' => 'Frase de teste.',
            'exibir_no_site' => true,
        ]);

        $resultado = (new RestauradorImagensDepoimento)->restaurar();

        $this->assertSame(0, $resultado['restauradas']);
        $this->assertSame(1, $resultado['ja_existiam']);
        $this->assertSame('conteudo-atual', Storage::disk('public')->get('depoimentos/depo-5348.jpg'));
    }

    public function test_comando_artisan_restaura_imagens(): void
    {
        Storage::fake('public');

        $arquivo = 'depo-5348.jpg';
        $this->assertFileExists(database_path('depoimentos-iniciais/'.$arquivo));

        Depoimento::create([
            'imagem_path' => 'depoimentos/'.$arquivo,
            'lugar' => Depoimento::LUGAR_CARROSSEL,
            'ordem' => 1,
            'tipo' => Depoimento::TIPO_PRINT,
            'frase' => 'Frase de teste.',
            'exibir_no_site' => true,
        ]);

        $this->artisan('depoimentos:restaurar-imagens')
            ->expectsOutputToContain('1 imagem(ns) restaurada(s)')
            ->assertSuccessful();

        Storage::disk('public')->assertExists('depoimentos/'.$arquivo);
    }
}
