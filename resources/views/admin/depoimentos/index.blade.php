@extends('layouts.admin')

@section('title', 'Depoimentos')

@section('content')
    <div>
        <div class="flex items-start justify-between mb-6 gap-4 flex-wrap">
            <div>
                <h1 class="text-3xl font-bold text-gray-800">Depoimentos</h1>
                <p class="text-sm text-gray-600 mt-1 max-w-3xl">
                    Depoimentos da página <strong>/mentoria</strong>. Para mudar a ordem, <strong>arraste</strong> a imagem.
                    Para mudar o lugar, arraste para outro bloco ou use a opção <strong>“Mover para”</strong> do card.
                    Tudo é salvo na hora.
                </p>
            </div>
            <a href="{{ route('depoimentos.create') }}" class="px-4 py-2 bg-primary hover:bg-primary-light text-white rounded transition">+ Novo depoimento</a>
        </div>

        @if(session('success'))
            <div class="p-4 bg-green-100 text-green-800 rounded mb-4">{{ session('success') }}</div>
        @endif

        <div class="p-4 mb-6 bg-yellow-50 border border-yellow-200 text-yellow-900 rounded text-sm">
            <strong>Antes de subir um print novo:</strong> esconda o nome da pessoa (contato do WhatsApp, nome no texto, número de inscrição, rosto).
            Dá para fazer no editor de fotos do celular, rabiscando por cima ou colocando um retângulo.
        </div>

        <div id="aviso-ordem" class="hidden fixed bottom-6 right-6 z-50 px-4 py-3 rounded shadow-lg text-sm text-white"></div>

        <div class="space-y-8">
            @foreach($lugares as $lugar => $rotulo)
                @php($itens = $porLugar->get($lugar, collect()))
                <section class="bg-white rounded shadow p-5">
                    <div class="flex items-center justify-between gap-4 flex-wrap mb-1">
                        <h2 class="text-lg font-bold text-gray-800">
                            {{ $rotulo }}
                            <span class="ml-2 text-sm font-normal text-gray-500" data-contador="{{ $lugar }}">{{ $itens->count() }}</span>
                        </h2>
                        <a href="{{ route('depoimentos.create', ['lugar' => $lugar]) }}" class="text-sm text-primary hover:text-primary-light font-medium">+ Adicionar aqui</a>
                    </div>
                    <p class="text-xs text-gray-500 mb-4">{{ \App\Models\Depoimento::DICAS_LUGAR[$lugar] }} Escondidos não contam.</p>

                    <div class="lista-depoimentos grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-4 min-h-[120px] rounded border-2 border-dashed border-transparent p-1"
                         data-lugar="{{ $lugar }}">
                        @foreach($itens as $d)
                            <div class="card-depoimento relative bg-gray-50 border border-gray-200 rounded overflow-hidden flex flex-col {{ $d->exibir_no_site ? '' : 'opacity-50' }}"
                                 data-id="{{ $d->id }}">
                                <div class="alca relative aspect-square bg-gray-200 cursor-grab active:cursor-grabbing overflow-hidden" title="Arraste para mudar a ordem">
                                    <img src="{{ $d->imagemUrl() }}" alt="" loading="lazy"
                                         class="w-full h-full object-cover {{ $d->ehFoto() ? 'object-center' : 'object-top' }} pointer-events-none select-none">
                                    <span class="numero absolute top-1 left-1 bg-black/75 text-white text-xs font-bold rounded px-1.5 py-0.5"></span>
                                    @unless($d->exibir_no_site)
                                        <span class="absolute top-1 right-1 bg-gray-800 text-white text-[10px] rounded px-1.5 py-0.5">Escondido</span>
                                    @endunless
                                </div>
                                <div class="p-2 flex flex-col gap-2 flex-1">
                                    <p class="text-xs text-gray-700 leading-snug line-clamp-3" title="{{ $d->frase }}">{{ $d->frase }}</p>
                                    <label class="text-[11px] text-gray-500 mt-auto">
                                        Mover para
                                        <select class="mover-para mt-0.5 w-full border border-gray-300 rounded text-xs py-1 px-1 bg-white">
                                            @foreach($lugares as $l => $r)
                                                <option value="{{ $l }}" @selected($l === $lugar)>{{ \Illuminate\Support\Str::limit($r, 26) }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <div class="flex gap-1">
                                        <a href="{{ route('depoimentos.edit', $d) }}" class="flex-1 text-center px-2 py-1 bg-primary hover:bg-primary-light text-white rounded text-xs transition">Editar</a>
                                        <form action="{{ route('depoimentos.visibilidade', $d) }}" method="POST" class="flex-1">
                                            @csrf
                                            <button type="submit" class="w-full px-2 py-1 border border-gray-300 hover:bg-gray-100 rounded text-xs transition">
                                                {{ $d->exibir_no_site ? 'Esconder' : 'Mostrar' }}
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
    <script>
        (function () {
            const listas = Array.from(document.querySelectorAll('.lista-depoimentos'));
            const aviso = document.getElementById('aviso-ordem');
            const token = document.querySelector('meta[name="csrf-token"]').content;
            let temporizador = null;

            function mostrarAviso(texto, erro) {
                aviso.textContent = texto;
                aviso.className = 'fixed bottom-6 right-6 z-50 px-4 py-3 rounded shadow-lg text-sm text-white ' + (erro ? 'bg-red-600' : 'bg-green-600');
                clearTimeout(temporizador);
                temporizador = setTimeout(() => aviso.classList.add('hidden'), erro ? 6000 : 2000);
            }

            function numerar() {
                listas.forEach((lista) => {
                    const cards = lista.querySelectorAll('.card-depoimento');
                    cards.forEach((card, i) => {
                        card.querySelector('.numero').textContent = i + 1;
                        card.querySelector('.mover-para').value = lista.dataset.lugar;
                    });
                    const contador = document.querySelector('[data-contador="' + lista.dataset.lugar + '"]');
                    if (contador) contador.textContent = cards.length;
                });
            }

            function salvar() {
                numerar();
                const lugares = {};
                listas.forEach((lista) => {
                    lugares[lista.dataset.lugar] = Array.from(lista.querySelectorAll('.card-depoimento')).map((c) => Number(c.dataset.id));
                });
                fetch(@json(route('depoimentos.reordenar')), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ lugares }),
                })
                    .then((r) => {
                        if (!r.ok) throw new Error(r.status);
                        mostrarAviso('Ordem salva ✓');
                    })
                    .catch(() => mostrarAviso('Não consegui salvar a ordem. Recarregue a página e tente de novo.', true));
            }

            if (window.Sortable) {
                listas.forEach((lista) => {
                    Sortable.create(lista, {
                        group: 'depoimentos',
                        animation: 150,
                        handle: '.alca',
                        ghostClass: 'opacity-30',
                        onEnd: salvar,
                    });
                });
            }

            document.querySelectorAll('.mover-para').forEach((select) => {
                select.addEventListener('change', () => {
                    const card = select.closest('.card-depoimento');
                    const destino = listas.find((l) => l.dataset.lugar === select.value);
                    if (!destino) return;
                    destino.appendChild(card);
                    salvar();
                    card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    card.classList.add('ring-4', 'ring-yellow-400');
                    setTimeout(() => card.classList.remove('ring-4', 'ring-yellow-400'), 1800);
                });
            });

            numerar();
        })();
    </script>
@endsection
