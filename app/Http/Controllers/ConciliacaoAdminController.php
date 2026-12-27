<?php

namespace App\Http\Controllers;

use App\Models\ConciliacaoEdital;
use App\Models\ConciliacaoResultado;
use App\Models\Configuracao;
use Illuminate\Http\Request;

class ConciliacaoAdminController extends Controller
{
    public const CHAVE_CODIGO = 'conciliacao.codigo';

    public const CHAVE_REGRAS = 'conciliacao.regras';

    public function index()
    {
        return view('admin.conciliacao.index');
    }

    /** Tela da base, carregada em iframe para o CSS dela não alterar o painel. */
    public function base()
    {
        return view('admin.conciliacao.base');
    }

    public function dados()
    {
        return response()->json([
            'editais' => (object) ConciliacaoEdital::query()->orderBy('id')->pluck('dados', 'codigo')->all(),
            'regras' => json_decode((string) Configuracao::valor(self::CHAVE_REGRAS, 'null')),
        ]);
    }

    public function salvarEdital(Request $request, string $codigo)
    {
        abort_if(strlen($request->getContent()) > 1500000, 413);

        $request->validate([
            'dados' => ['required', 'array'],
            'dados.n' => ['required', 'string', 'max:255'],
            'dados.m' => ['required', 'array'],
        ]);

        ConciliacaoEdital::query()->updateOrCreate(
            ['codigo' => $codigo],
            // Lê o corpo original: os middlewares globais trocam texto vazio por null.
            ['dados' => json_decode($request->getContent(), true)['dados']],
        );

        return response()->json(['ok' => true]);
    }

    public function excluirEdital(string $codigo)
    {
        ConciliacaoEdital::query()->where('codigo', $codigo)->delete();

        return response()->json(['ok' => true]);
    }

    public function salvarRegras(Request $request)
    {
        $regras = $request->validate([
            'padrao' => ['required', 'numeric', 'min:0.5', 'max:40'],
            'reserva' => ['required', 'numeric', 'min:0', 'max:80'],
            'limite' => ['required', 'numeric', 'min:10', 'max:90'],
        ]);

        Configuracao::definir(self::CHAVE_REGRAS, json_encode($regras));

        return response()->json(['ok' => true]);
    }

    public function resultados()
    {
        return view('admin.conciliacao.resultados', [
            'resultados' => ConciliacaoResultado::query()->latest()->paginate(50),
            'codigo' => $codigo = Configuracao::valor(self::CHAVE_CODIGO),
            'link' => $codigo ? $this->linkDoAluno($codigo) : null,
        ]);
    }

    /** A página do aluno fica no site, na raiz do domínio, e não dentro de /server. */
    private function linkDoAluno(string $codigo): string
    {
        return preg_replace('#/server/?$#', '', rtrim(url('/'), '/')).'/conciliacao-de-editais/?c='.urlencode($codigo);
    }

    public function resultado(ConciliacaoResultado $resultado)
    {
        return view('admin.conciliacao.resultado', compact('resultado'));
    }

    public function excluirResultado(ConciliacaoResultado $resultado)
    {
        $resultado->delete();

        return redirect()->route('conciliacao-admin.resultados')->with('success', 'Resultado excluído.');
    }

    public function salvarCodigo(Request $request)
    {
        $dados = $request->validate([
            'codigo' => ['nullable', 'string', 'min:4', 'max:40', 'regex:/^[\pL\pN_-]+$/u'],
        ], [
            'codigo.min' => 'Use pelo menos 4 caracteres.',
            'codigo.regex' => 'Use só letras, números, hífen e sublinhado.',
        ]);

        Configuracao::definir(self::CHAVE_CODIGO, trim($dados['codigo'] ?? ''));

        return redirect()->route('conciliacao-admin.resultados')->with(
            'success',
            empty($dados['codigo']) ? 'Teste fechado para os alunos.' : 'Link dos alunos atualizado.'
        );
    }
}
