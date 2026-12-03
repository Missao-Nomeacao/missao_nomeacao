<?php

namespace Tests\Feature;

use App\Models\Depoimento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DepoimentoAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function depoimento(array $dados = []): Depoimento
    {
        return Depoimento::create(array_merge([
            'imagem_path' => 'depoimentos/teste.jpg',
            'lugar' => Depoimento::LUGAR_CARROSSEL,
            'ordem' => 1,
            'tipo' => Depoimento::TIPO_PRINT,
            'frase' => 'Mudou minha rotina de estudos.',
            'exibir_no_site' => true,
        ], $dados));
    }

    #[Test]
    public function visitante_nao_acessa_os_depoimentos(): void
    {
        $this->get(route('depoimentos.index'))->assertRedirect(route('login'));
        $this->post(route('depoimentos.reordenar'), [])->assertRedirect(route('login'));
    }

    #[Test]
    public function admin_ve_os_quatro_lugares(): void
    {
        $this->depoimento(['frase' => 'Frase do carrossel']);

        $this->actingAs(User::factory()->create())
            ->get(route('depoimentos.index'))
            ->assertOk()
            ->assertSee('Depois da Transformação')
            ->assertSee('Antes da oferta')
            ->assertSee('Frase do carrossel');
    }

    #[Test]
    public function admin_adiciona_depoimento_no_inicio_do_lugar(): void
    {
        $antigo = $this->depoimento(['lugar' => Depoimento::LUGAR_METODO_ONE, 'ordem' => 1]);

        $this->actingAs(User::factory()->create())
            ->post(route('depoimentos.store'), [
                'imagem' => UploadedFile::fake()->image('print.png', 600, 1200),
                'tipo' => Depoimento::TIPO_PRINT,
                'frase' => 'Acertos subiram para 85%.',
                'legenda' => 'Aluna da mentoria',
                'lugar' => Depoimento::LUGAR_METODO_ONE,
                'posicao' => 'inicio',
                'exibir_no_site' => '1',
            ])
            ->assertRedirect(route('depoimentos.index'));

        $novo = Depoimento::where('frase', 'Acertos subiram para 85%.')->firstOrFail();
        $this->assertSame(1, $novo->ordem);
        $this->assertSame(2, $antigo->fresh()->ordem);
        Storage::disk('public')->assertExists($novo->imagem_path);
    }

    #[Test]
    public function novo_depoimento_exige_imagem_e_frase(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('depoimentos.store'), [
                'tipo' => Depoimento::TIPO_PRINT,
                'lugar' => Depoimento::LUGAR_CARROSSEL,
            ])
            ->assertSessionHasErrors(['imagem', 'frase']);
    }

    #[Test]
    public function arrastar_salva_ordem_e_lugar(): void
    {
        $a = $this->depoimento(['ordem' => 1]);
        $b = $this->depoimento(['ordem' => 2]);
        $c = $this->depoimento(['ordem' => 3]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('depoimentos.reordenar'), [
                'lugares' => [
                    Depoimento::LUGAR_CARROSSEL => [$c->id, $a->id],
                    Depoimento::LUGAR_TRANSFORMACAO => [$b->id],
                ],
            ])
            ->assertOk();

        $this->assertSame([Depoimento::LUGAR_CARROSSEL, 2], [$a->fresh()->lugar, $a->fresh()->ordem]);
        $this->assertSame([Depoimento::LUGAR_TRANSFORMACAO, 1], [$b->fresh()->lugar, $b->fresh()->ordem]);
        $this->assertSame(1, $c->fresh()->ordem);
    }

    #[Test]
    public function esconder_tira_da_api_publica(): void
    {
        $visivel = $this->depoimento(['frase' => 'Visível']);
        $escondido = $this->depoimento(['frase' => 'Escondido', 'ordem' => 2]);

        $this->actingAs(User::factory()->create())
            ->post(route('depoimentos.visibilidade', $escondido))
            ->assertRedirect(route('depoimentos.index'));

        $this->assertFalse($escondido->fresh()->exibir_no_site);

        $this->getJson('/api/depoimentos')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $visivel->id)
            ->assertJsonPath('data.0.lugar', Depoimento::LUGAR_CARROSSEL)
            ->assertJsonPath('data.0.foto', false);
    }

    #[Test]
    public function apagar_remove_a_imagem(): void
    {
        Storage::disk('public')->put('depoimentos/teste.jpg', 'x');
        $d = $this->depoimento();

        $this->actingAs(User::factory()->create())
            ->delete(route('depoimentos.destroy', $d))
            ->assertRedirect(route('depoimentos.index'));

        $this->assertModelMissing($d);
        Storage::disk('public')->assertMissing('depoimentos/teste.jpg');
    }
}
