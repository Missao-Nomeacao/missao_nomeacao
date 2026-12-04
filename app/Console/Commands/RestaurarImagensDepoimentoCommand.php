<?php

namespace App\Console\Commands;

use App\Services\Depoimentos\RestauradorImagensDepoimento;
use Illuminate\Console\Command;

class RestaurarImagensDepoimentoCommand extends Command
{
    protected $signature = 'depoimentos:restaurar-imagens';

    protected $description = 'Recoloca imagens de depoimento faltando a partir de database/depoimentos-iniciais';

    public function handle(RestauradorImagensDepoimento $restaurador): int
    {
        $resultado = $restaurador->restaurar();

        $this->info(sprintf(
            'Depoimentos: %d imagem(ns) restaurada(s), %d já no disco, %d sem arquivo-semente.',
            $resultado['restauradas'],
            $resultado['ja_existiam'],
            $resultado['sem_semente'],
        ));

        return self::SUCCESS;
    }
}
