<?php

namespace App\Services\Depoimentos;

use App\Models\Depoimento;
use Illuminate\Support\Facades\Storage;

/**
 * Recoloca no disco público as imagens de depoimento que sumiram
 * (ex.: rsync --delete no deploy) quando o arquivo-semente ainda
 * está em database/depoimentos-iniciais.
 */
class RestauradorImagensDepoimento
{
    public function restaurar(): array
    {
        $disco = Storage::disk('public');
        $pastaSemente = database_path('depoimentos-iniciais');
        $restauradas = 0;
        $jaExistiam = 0;
        $semSemente = 0;

        foreach (Depoimento::query()->orderBy('id')->get() as $depoimento) {
            $caminho = (string) $depoimento->imagem_path;

            if ($caminho === '') {
                $semSemente++;

                continue;
            }

            if ($disco->exists($caminho)) {
                $jaExistiam++;

                continue;
            }

            $semente = $pastaSemente.'/'.basename($caminho);

            if (! is_file($semente)) {
                $semSemente++;

                continue;
            }

            $disco->put($caminho, (string) file_get_contents($semente));
            $restauradas++;
        }

        return [
            'restauradas' => $restauradas,
            'ja_existiam' => $jaExistiam,
            'sem_semente' => $semSemente,
        ];
    }
}
