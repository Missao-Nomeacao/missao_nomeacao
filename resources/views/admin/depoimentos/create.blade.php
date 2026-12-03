@extends('layouts.admin')

@section('title', 'Novo depoimento')

@section('content')
    <div>
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-800">Novo depoimento</h1>
            <a href="{{ route('depoimentos.index') }}" class="text-sm text-primary hover:text-primary-light">← Voltar para depoimentos</a>
        </div>

        @include('admin.depoimentos._form')
    </div>
@endsection
