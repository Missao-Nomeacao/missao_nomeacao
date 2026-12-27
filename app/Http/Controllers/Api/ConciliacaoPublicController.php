<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ConciliacaoAdminController;
use App\Http\Controllers\Controller;
use App\Models\ConciliacaoEdital;
use App\Models\ConciliacaoResultado;
use App\Models\Configuracao;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Alimenta a página /conciliacao-de-editais do site. O aluno não tem login: o link leva o código. */
class ConciliacaoPublicController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->exigirCodigo($request);

        $editais = ConciliacaoEdital::query()->orderBy('id')->get()
            ->mapWithKeys(fn (ConciliacaoEdital $edital) => [$edital->codigo => $edital->paraAluno()])
            ->filter();

        return response()->json([
            'editais' => (object) $editais->all(),
            'regras' => json_decode((string) Configuracao::valor(ConciliacaoAdminController::CHAVE_REGRAS, 'null')),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->exigirCodigo($request);
        abort_if(strlen($request->getContent()) > 200000, 413);

        $dados = $request->validate([
            'tentativa' => ['required', 'string', 'min:12', 'max:60'],
            'nome' => ['required', 'string', 'max:120'],
            'concurso_atual' => ['required', 'string', 'max:255'],
            'concursos_novos' => ['required', 'string', 'max:1000'],
            'resultado' => ['required', 'string', 'max:255'],
            'relatorio' => ['required', 'array'],
            'respostas' => ['required', 'array', 'max:60'],
            'avaliacao' => ['nullable', 'in:'.implode(',', array_keys(ConciliacaoResultado::AVALIACOES))],
            'comentario' => ['nullable', 'string', 'max:1500'],
        ]);

        ConciliacaoResultado::query()->updateOrCreate(['tentativa' => $dados['tentativa']], $dados);

        return response()->json(['ok' => true]);
    }

    private function exigirCodigo(Request $request): void
    {
        $codigo = Configuracao::valor(ConciliacaoAdminController::CHAVE_CODIGO);
        $informado = trim((string) $request->header('X-Conciliacao-Codigo'));

        abort_unless($codigo !== null && hash_equals(mb_strtolower($codigo), mb_strtolower($informado)), 403);
    }
}
