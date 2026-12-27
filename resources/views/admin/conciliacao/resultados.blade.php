@extends('layouts.admin')

@section('title', 'Resultados da conciliação')

@section('bare')
    @include('admin.conciliacao.abas')
    <div class="px-4 pb-8 md:px-8">
        @if (session('success'))
            <div class="p-4 bg-green-100 text-green-800 rounded mb-4">{{ session('success') }}</div>
        @endif

        <div class="bg-white rounded shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-800">Link dos alunos</h2>
            @if ($codigo)
                <p class="mt-2 text-gray-700">Envie este link aos alunos. Eles abrem a página do site direto, sem login.</p>
                <p class="mt-2"><input readonly onfocus="this.select()" aria-label="Link do teste" class="w-full rounded border border-gray-300 px-3 py-2 text-gray-800" value="{{ $link }}"></p>
            @else
                <p class="mt-2 text-gray-700">O teste está fechado. Defina um código e salve para gerar o link.</p>
            @endif
            <form action="{{ route('conciliacao-admin.codigo') }}" method="POST" class="mt-4 flex flex-wrap items-end gap-3">
                @csrf
                @method('PUT')
                <label class="text-sm text-gray-700">Código do link
                    <input name="codigo" value="{{ old('codigo', $codigo) }}" maxlength="40" class="mt-1 block rounded border border-gray-300 px-3 py-2">
                </label>
                <button type="submit" class="px-4 py-2 bg-primary hover:bg-primary-light text-white rounded transition">Salvar</button>
            </form>
            <p class="mt-2 text-sm text-gray-600">Trocar o código cria um link novo e desativa o antigo. Deixe vazio para fechar o teste.</p>
            @error('codigo')<p class="mt-2 text-red-700">{{ $message }}</p>@enderror
        </div>

        <div class="bg-white rounded shadow-lg overflow-x-auto">
            <table class="w-full">
                <thead class="bg-primary text-white">
                    <tr>
                        @foreach (['Aluno', 'Estuda para', 'Pensa em', 'Resultado', 'Avaliação', 'Data', ''] as $titulo)
                            <th class="px-4 py-3 text-left text-sm font-semibold">{{ $titulo }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($resultados as $resultado)
                        <tr class="border-t border-gray-200 align-top text-sm text-gray-800">
                            <td class="px-4 py-4">{{ $resultado->nome }}</td>
                            <td class="px-4 py-4">{{ $resultado->concurso_atual }}</td>
                            <td class="px-4 py-4">{{ $resultado->concursos_novos }}</td>
                            <td class="px-4 py-4 font-semibold">{{ $resultado->resultado }}</td>
                            <td class="px-4 py-4">{{ \App\Models\ConciliacaoResultado::AVALIACOES[$resultado->avaliacao] ?? 'Não avaliou' }}@if ($resultado->comentario)<br><span class="text-gray-600">{{ $resultado->comentario }}</span>@endif</td>
                            <td class="px-4 py-4 whitespace-nowrap">{{ $resultado->created_at->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-4"><a href="{{ route('conciliacao-admin.resultados.show', $resultado) }}" class="underline">Ver</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-gray-600">Nenhum aluno fez o teste ainda.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $resultados->links() }}</div>
    </div>
@endsection
