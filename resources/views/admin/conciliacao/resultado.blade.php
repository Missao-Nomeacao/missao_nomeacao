@extends('layouts.admin')

@section('title', 'Resultado de '.$resultado->nome)

@php($r = $resultado->relatorio)

@section('content')
    <a href="{{ route('conciliacao-admin.resultados') }}" class="underline text-gray-700">Voltar aos resultados</a>
    <div class="mt-4 max-w-4xl space-y-6 text-gray-800">
        <div class="bg-white rounded shadow-lg p-6">
            <p class="text-sm text-gray-600">{{ $resultado->nome }}, {{ $resultado->created_at->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}</p>
            <h1 class="mt-1 text-2xl font-bold">{{ $resultado->resultado }}</h1>
            <p class="mt-2">{{ $r['s'] ?? '' }}</p>
            <p class="mt-3 text-sm">Estuda para: {{ $resultado->concurso_atual }}<br>Pensa em: {{ $resultado->concursos_novos }}</p>
            <p class="mt-3 text-sm"><strong>Avaliação do aluno:</strong> {{ \App\Models\ConciliacaoResultado::AVALIACOES[$resultado->avaliacao] ?? 'não avaliou' }}@if ($resultado->comentario). {{ $resultado->comentario }}@endif</p>
        </div>

        @foreach (['rot' => 'Como fica o estudo', 'fases' => 'Como dividir o estudo até as provas', 'pq' => 'Por que este é o caminho', 'f' => 'O que fazer agora', 'out' => 'Outros concursos', 'at' => 'Pontos de atenção'] as $chave => $titulo)
            @if (! empty($r[$chave]) && is_array($r[$chave]))
                <div class="bg-white rounded shadow-lg p-6">
                    <h2 class="text-lg font-bold">{{ $titulo }}</h2>
                    <ul class="mt-2 list-disc space-y-2 pl-5">
                        @foreach ($r[$chave] as $item)
                            <li>@if (is_array($item))<strong>{{ $item[0] ?? '' }}:</strong> {{ implode('. ', array_filter(array_slice($item, 1), 'is_string')) }}@else{{ $item }}@endif</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach

        @if (! empty($r['arg']))
            <div class="bg-white rounded shadow-lg p-6"><h2 class="text-lg font-bold">O motivo, nas palavras do aluno</h2><p class="mt-2">{{ $r['arg'] }}</p></div>
        @endif

        <div class="bg-white rounded shadow-lg p-6">
            <h2 class="text-lg font-bold">Respostas</h2>
            <dl class="mt-2 space-y-3">
                @foreach ($resultado->respostas as $resposta)
                    <div><dt class="text-sm text-gray-600">{{ $resposta[0] ?? '' }}</dt><dd class="font-semibold">{{ $resposta[1] ?? '' }}</dd></div>
                @endforeach
            </dl>
        </div>

        <form action="{{ route('conciliacao-admin.resultados.destroy', $resultado) }}" method="POST" onsubmit="return confirm('Excluir este resultado?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="px-4 py-2 bg-red-700 hover:bg-red-800 text-white rounded transition">Excluir resultado</button>
        </form>
    </div>
@endsection
