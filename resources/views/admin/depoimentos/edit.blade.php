@extends('layouts.admin')

@section('title', 'Editar depoimento')

@section('content')
    <div>
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-800">Editar depoimento</h1>
            <a href="{{ route('depoimentos.index') }}" class="text-sm text-primary hover:text-primary-light">← Voltar para depoimentos</a>
        </div>

        @include('admin.depoimentos._form')

        <div class="mt-8 p-6 bg-red-50 border border-red-200 rounded-lg max-w-3xl">
            <h3 class="text-lg font-bold text-red-800 mb-2">Apagar depoimento</h3>
            <p class="text-sm text-red-700 mb-4">Apaga a imagem de vez. Se quiser só tirar do site por um tempo, use “Esconder” na lista.</p>
            <form action="{{ route('depoimentos.destroy', $depoimento) }}" method="POST" onsubmit="return confirm('Apagar este depoimento de vez?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded transition">Apagar</button>
            </form>
        </div>
    </div>
@endsection
