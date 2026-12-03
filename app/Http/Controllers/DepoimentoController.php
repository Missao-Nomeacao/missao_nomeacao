<?php

namespace App\Http\Controllers;

use App\Models\Depoimento;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DepoimentoController extends Controller
{
    // Largura máxima guardada: prints e fotos ficam leves no site.
    private const LARGURA_MAXIMA = 1400;

    public function index()
    {
        $porLugar = Depoimento::query()->ordenado()->get()->groupBy('lugar');

        return view('admin.depoimentos.index', [
            'porLugar' => $porLugar,
            'lugares' => Depoimento::LUGARES,
        ]);
    }

    public function create(Request $request)
    {
        $lugar = array_key_exists($request->query('lugar'), Depoimento::LUGARES)
            ? $request->query('lugar')
            : Depoimento::LUGAR_CARROSSEL;

        return view('admin.depoimentos.create', [
            'depoimento' => new Depoimento([
                'lugar' => $lugar,
                'tipo' => Depoimento::TIPO_PRINT,
                'exibir_no_site' => true,
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $dados = $this->validar($request, true);
        $dados['imagem_path'] = $this->guardarImagem($request->file('imagem'));
        $dados['ordem'] = $this->ordemDoNovo($dados['lugar'], $request->input('posicao'));

        Depoimento::create($dados);

        return redirect()->route('depoimentos.index')->with('success', 'Depoimento adicionado. Ele já aparece no site.');
    }

    public function edit(Depoimento $depoimento)
    {
        return view('admin.depoimentos.edit', compact('depoimento'));
    }

    public function update(Request $request, Depoimento $depoimento)
    {
        $dados = $this->validar($request, false);

        if ($request->hasFile('imagem')) {
            $antiga = $depoimento->imagem_path;
            $dados['imagem_path'] = $this->guardarImagem($request->file('imagem'));
            Storage::disk('public')->delete($antiga);
        }

        if ($dados['lugar'] !== $depoimento->lugar) {
            $dados['ordem'] = $this->ordemDoNovo($dados['lugar'], 'fim');
        }

        $depoimento->update($dados);

        return redirect()->route('depoimentos.index')->with('success', 'Depoimento atualizado. O site já mostra a mudança.');
    }

    public function destroy(Depoimento $depoimento)
    {
        Storage::disk('public')->delete($depoimento->imagem_path);
        $depoimento->delete();

        return redirect()->route('depoimentos.index')->with('success', 'Depoimento apagado.');
    }

    public function alternarVisibilidade(Depoimento $depoimento)
    {
        $depoimento->update(['exibir_no_site' => ! $depoimento->exibir_no_site]);

        return redirect()->route('depoimentos.index')->with(
            'success',
            $depoimento->exibir_no_site ? 'Depoimento voltou a aparecer no site.' : 'Depoimento escondido do site (continua guardado aqui).'
        );
    }

    // Recebe a lista inteira depois de arrastar: { lugares: { "carrossel": [3, 1, 2], ... } }
    public function reordenar(Request $request): JsonResponse
    {
        $request->validate([
            'lugares' => ['required', 'array'],
            'lugares.*' => ['array'],
            'lugares.*.*' => ['integer'],
        ]);

        DB::transaction(function () use ($request) {
            foreach ($request->input('lugares') as $lugar => $ids) {
                if (! array_key_exists($lugar, Depoimento::LUGARES)) {
                    continue;
                }

                foreach (array_values($ids) as $posicao => $id) {
                    Depoimento::whereKey($id)->update(['lugar' => $lugar, 'ordem' => $posicao + 1]);
                }
            }
        });

        return response()->json(['ok' => true]);
    }

    private function validar(Request $request, bool $novo): array
    {
        $dados = $request->validate([
            'imagem' => [$novo ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
            'lugar' => ['required', Rule::in(array_keys(Depoimento::LUGARES))],
            'tipo' => ['required', Rule::in(array_keys(Depoimento::TIPOS))],
            'frase' => ['required', 'string', 'max:400'],
            'legenda' => ['nullable', 'string', 'max:120'],
        ], [
            'imagem.required' => 'Escolha a imagem do depoimento.',
            'imagem.image' => 'O arquivo precisa ser uma imagem.',
            'imagem.mimes' => 'Use imagem JPG, PNG ou WEBP. Foto do iPhone (HEIC): envie pelo WhatsApp para você mesma e salve de novo, que ela vira JPG.',
            'imagem.max' => 'A imagem passou de 15 MB.',
            'frase.required' => 'Escreva a frase de destaque que aparece embaixo da imagem.',
            'frase.max' => 'A frase ficou longa demais (até 400 caracteres).',
        ]);

        $dados['exibir_no_site'] = $request->boolean('exibir_no_site');
        unset($dados['imagem']);

        return $dados;
    }

    private function ordemDoNovo(string $lugar, ?string $posicao): int
    {
        if ($posicao === 'inicio') {
            Depoimento::where('lugar', $lugar)->increment('ordem');

            return 1;
        }

        return (int) Depoimento::where('lugar', $lugar)->max('ordem') + 1;
    }

    private function guardarImagem(UploadedFile $arquivo): string
    {
        $nome = 'depoimentos/'.now()->format('Ymd-His').'-'.Str::lower(Str::random(6));
        $reduzida = $this->reduzir($arquivo->getRealPath());

        if ($reduzida !== null) {
            Storage::disk('public')->put($nome.'.jpg', $reduzida);

            return $nome.'.jpg';
        }

        $extensao = strtolower($arquivo->getClientOriginalExtension() ?: 'jpg');

        return $arquivo->storeAs(dirname($nome), basename($nome).'.'.$extensao, 'public');
    }

    // Reduz imagens grandes para JPG com GD. Devolve null para manter o original.
    private function reduzir(string $caminho): ?string
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        $info = @getimagesize($caminho);

        if (! $info || $info[0] <= self::LARGURA_MAXIMA) {
            return null;
        }

        $origem = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($caminho),
            IMAGETYPE_PNG => @imagecreatefrompng($caminho),
            IMAGETYPE_WEBP => @imagecreatefromwebp($caminho),
            default => false,
        };

        if (! $origem) {
            return null;
        }

        $altura = (int) round($info[1] * self::LARGURA_MAXIMA / $info[0]);
        $destino = imagecreatetruecolor(self::LARGURA_MAXIMA, $altura);
        imagefill($destino, 0, 0, imagecolorallocate($destino, 255, 255, 255));
        imagecopyresampled($destino, $origem, 0, 0, 0, 0, self::LARGURA_MAXIMA, $altura, $info[0], $info[1]);

        ob_start();
        imagejpeg($destino, null, 85);
        $bytes = ob_get_clean();

        imagedestroy($origem);
        imagedestroy($destino);

        return $bytes ?: null;
    }
}
