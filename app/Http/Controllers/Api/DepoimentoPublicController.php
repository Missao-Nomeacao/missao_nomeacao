<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Depoimento;

class DepoimentoPublicController extends Controller
{
    public function index()
    {
        $depoimentos = Depoimento::query()->publicos()->ordenado()->get();

        return response()->json([
            'data' => $depoimentos->map(fn (Depoimento $d) => [
                'id' => $d->id,
                'lugar' => $d->lugar,
                'ordem' => $d->ordem,
                'imagem_url' => $d->imagemUrl(),
                'frase' => $d->frase,
                'legenda' => $d->legenda,
                'foto' => $d->ehFoto(),
            ])->values(),
        ]);
    }
}
