@php($isEdit = $depoimento->exists)

@if($errors->any())
    <div class="p-4 mb-4 bg-red-100 text-red-800 rounded border border-red-300 max-w-3xl">
        <p class="font-bold">Não deu para salvar:</p>
        <ul class="list-disc list-inside mt-2">
            @foreach($errors->all() as $erro)
                <li>{{ $erro }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ $isEdit ? route('depoimentos.update', $depoimento) : route('depoimentos.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6 max-w-3xl">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <section class="bg-white p-6 rounded shadow space-y-5">
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Imagem {{ $isEdit ? '(só se quiser trocar)' : '' }}</label>
            <div class="flex items-start gap-4 flex-wrap">
                <img id="previa-imagem" src="{{ $isEdit ? $depoimento->imagemUrl() : '' }}" alt=""
                     class="w-40 max-h-64 object-contain object-top rounded border bg-gray-100 {{ $isEdit ? '' : 'hidden' }}">
                <div class="flex-1 min-w-[220px]">
                    <input type="file" name="imagem" accept="image/jpeg,image/png,image/webp" {{ $isEdit ? '' : 'required' }}
                           class="block w-full text-sm text-gray-700 file:mr-3 file:px-4 file:py-2 file:rounded file:border-0 file:bg-primary file:text-white hover:file:bg-primary-light">
                    <p class="text-xs text-gray-500 mt-2">JPG, PNG ou WEBP. <strong>Confira se nenhum nome aparece</strong> antes de salvar.</p>
                </div>
            </div>
        </div>

        <div>
            <span class="block text-sm font-semibold text-gray-700 mb-1">Tipo</span>
            <div class="flex gap-6 flex-wrap text-sm">
                @foreach(\App\Models\Depoimento::TIPOS as $valor => $rotulo)
                    <label class="flex items-center gap-2">
                        <input type="radio" name="tipo" value="{{ $valor }}" @checked(old('tipo', $depoimento->tipo) === $valor)>
                        {{ $rotulo }}
                    </label>
                @endforeach
            </div>
            <p class="text-xs text-gray-500 mt-1">Print: o card mostra o topo da conversa e o botão “Ler completo”. Foto: o card mostra a foto inteira centralizada.</p>
        </div>

        <div>
            <label for="frase" class="block text-sm font-semibold text-gray-700 mb-1">Frase de destaque</label>
            <textarea id="frase" name="frase" rows="3" maxlength="400" required
                      class="w-full border border-gray-300 rounded px-3 py-2 text-sm">{{ old('frase', $depoimento->frase) }}</textarea>
            <p class="text-xs text-gray-500 mt-1">Aparece embaixo da imagem, com marca-texto. Copie o trecho mais forte do depoimento, sem nomes.</p>
        </div>

        <div>
            <label for="legenda" class="block text-sm font-semibold text-gray-700 mb-1">Legenda (opcional)</label>
            <input id="legenda" type="text" name="legenda" maxlength="120" value="{{ old('legenda', $depoimento->legenda) }}"
                   placeholder="Ex.: Aluna, 3 meses de mentoria"
                   class="w-full border border-gray-300 rounded px-3 py-2 text-sm">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="lugar" class="block text-sm font-semibold text-gray-700 mb-1">Onde aparece</label>
                <select id="lugar" name="lugar" class="w-full border border-gray-300 rounded px-3 py-2 text-sm bg-white">
                    @foreach(\App\Models\Depoimento::LUGARES as $valor => $rotulo)
                        <option value="{{ $valor }}" @selected(old('lugar', $depoimento->lugar) === $valor)>{{ $rotulo }}</option>
                    @endforeach
                </select>
            </div>
            @unless($isEdit)
                <div>
                    <label for="posicao" class="block text-sm font-semibold text-gray-700 mb-1">Posição</label>
                    <select id="posicao" name="posicao" class="w-full border border-gray-300 rounded px-3 py-2 text-sm bg-white">
                        <option value="inicio" @selected(old('posicao') === 'inicio')>Primeiro da lista</option>
                        <option value="fim" @selected(old('posicao', 'fim') === 'fim')>Último da lista</option>
                    </select>
                </div>
            @endunless
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="exibir_no_site" value="0">
            <input type="checkbox" name="exibir_no_site" value="1" @checked(old('exibir_no_site', $depoimento->exibir_no_site))>
            Mostrar no site
        </label>
    </section>

    <div class="flex gap-3">
        <button type="submit" class="px-6 py-2 bg-primary hover:bg-primary-light text-white rounded transition">{{ $isEdit ? 'Salvar alterações' : 'Adicionar depoimento' }}</button>
        <a href="{{ route('depoimentos.index') }}" class="px-6 py-2 border border-gray-300 rounded hover:bg-gray-50 transition">Cancelar</a>
    </div>
</form>

<script>
    document.querySelector('input[name="imagem"]').addEventListener('change', function () {
        const arquivo = this.files && this.files[0];
        const previa = document.getElementById('previa-imagem');
        if (!arquivo) return;
        previa.src = URL.createObjectURL(arquivo);
        previa.classList.remove('hidden');
    });
</script>
