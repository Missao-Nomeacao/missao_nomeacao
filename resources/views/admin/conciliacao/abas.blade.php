<div class="flex flex-wrap gap-2 p-4 md:px-8">
    @foreach (['conciliacao-admin.index' => 'Base de editais', 'conciliacao-admin.resultados' => 'Resultados dos alunos'] as $rota => $rotulo)
        <a href="{{ route($rota) }}" class="px-4 py-2 rounded transition {{ request()->routeIs($rota) ? 'bg-primary text-white' : 'bg-white text-gray-800 shadow hover:bg-gray-100' }}">{{ $rotulo }}</a>
    @endforeach
</div>
