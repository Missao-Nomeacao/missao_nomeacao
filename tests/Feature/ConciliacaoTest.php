<?php

namespace Tests\Feature;

use App\Models\ConciliacaoEdital;
use App\Models\ConciliacaoResultado;
use App\Models\Configuracao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ConciliacaoTest extends TestCase
{
    use RefreshDatabase;

    private function edital(array $extra = []): array
    {
        return $extra + ['n' => 'Órgão A', 'c' => '', 'tipo' => 'edital', 'fonte' => 'f1', 'm' => [['d' => 'Português', 't' => ['Crase'], 'k' => ['Crase'], 'h' => [2]]]];
    }

    private function envio(array $extra = []): array
    {
        return $extra + [
            'tentativa' => 'tentativa-0001',
            'nome' => 'Ana',
            'concurso_atual' => 'Órgão A',
            'concursos_novos' => 'Órgão B',
            'resultado' => 'Concilie A e B',
            'relatorio' => ['s' => 'Resumo', 'pq' => [['Motivo', 'Texto do motivo']], 'f' => ['Primeiro passo']],
            'respostas' => [['Quanto você estuda?', 'De 10 a 20 horas']],
        ];
    }

    private function cabecalho(string $codigo = 'Missao27'): array
    {
        Configuracao::definir('conciliacao.codigo', 'missao27');

        return ['X-Conciliacao-Codigo' => $codigo];
    }

    public function test_area_da_mentora_exige_login(): void
    {
        $this->get(route('conciliacao-admin.index'))->assertRedirect(route('login'));
        $this->get(route('conciliacao-admin.dados'))->assertRedirect(route('login'));
        $this->postJson(route('conciliacao-admin.editais.salvar', 'e1'), ['dados' => $this->edital()])->assertUnauthorized();
        $this->get(route('conciliacao-admin.resultados'))->assertRedirect(route('login'));
    }

    public function test_admin_grava_le_e_exclui_edital(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('conciliacao-admin.index'))->assertOk()->assertSee('Conciliação de edital');
        $this->postJson(route('conciliacao-admin.editais.salvar', 'e1'), ['dados' => $this->edital()])->assertOk();
        $this->assertSame('', ConciliacaoEdital::first()->dados['c']);
        $this->getJson(route('conciliacao-admin.dados'))->assertJsonPath('editais.e1.n', 'Órgão A');
        $this->postJson(route('conciliacao-admin.editais.salvar', 'e2'), ['dados' => ['n' => 'Sem matérias']])->assertUnprocessable();
        $this->deleteJson(route('conciliacao-admin.editais.excluir', 'e1'))->assertOk();
        $this->assertSame(0, ConciliacaoEdital::count());
    }

    public function test_teste_fica_fechado_sem_codigo_ou_com_codigo_errado(): void
    {
        $this->getJson('/api/conciliacao', ['X-Conciliacao-Codigo' => 'missao27'])->assertForbidden();
        $this->getJson('/api/conciliacao', $this->cabecalho('errado'))->assertForbidden();
        $this->getJson('/api/conciliacao')->assertForbidden();
        $this->postJson('/api/conciliacao/resultados', $this->envio())->assertForbidden();
    }

    public function test_aluno_com_o_link_nao_recebe_rascunho_nem_auditoria(): void
    {
        ConciliacaoEdital::create(['codigo' => 'e1', 'dados' => $this->edital()]);
        ConciliacaoEdital::create(['codigo' => 'e2', 'dados' => $this->edital(['rasc' => true])]);

        $this->getJson('/api/conciliacao', $this->cabecalho())
            ->assertJsonPath('editais.e1.n', 'Órgão A')
            ->assertJsonMissingPath('editais.e2')
            ->assertJsonMissingPath('editais.e1.fonte');
    }

    public function test_resultado_do_aluno_chega_ao_painel_com_a_avaliacao(): void
    {
        $this->postJson('/api/conciliacao/resultados', $this->envio(), $this->cabecalho())->assertOk();
        $this->postJson('/api/conciliacao/resultados', $this->envio(['avaliacao' => 'parte', 'comentario' => '<b>Longo</b>']), $this->cabecalho())->assertOk();
        $this->assertSame(1, ConciliacaoResultado::count());

        $this->actingAs(User::factory()->create());
        $this->get(route('conciliacao-admin.resultados'))->assertSee('Ana')->assertSee('Fez sentido em parte')->assertDontSee('<b>Longo</b>', false);
        $this->get(route('conciliacao-admin.resultados.show', ConciliacaoResultado::first()))
            ->assertSee('Texto do motivo')->assertSee('Primeiro passo')->assertSee('De 10 a 20 horas');
    }

    public function test_link_do_aluno_aponta_para_o_site_e_nao_para_o_server(): void
    {
        $this->actingAs(User::factory()->create());
        URL::forceRootUrl('https://missaonomeacao.com.br/server');
        $this->put('http://localhost/admin/conciliacao/codigo', ['codigo' => 'outro-codigo'])->assertSessionHas('success');

        $this->get('http://localhost/admin/conciliacao/resultados')->assertSee('://missaonomeacao.com.br/conciliacao-de-editais/?c=outro-codigo');
        $this->getJson('http://localhost/api/conciliacao', ['X-Conciliacao-Codigo' => 'missao27'])->assertForbidden();
    }
}
