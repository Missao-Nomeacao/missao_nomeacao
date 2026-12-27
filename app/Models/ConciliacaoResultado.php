<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConciliacaoResultado extends Model
{
    public const AVALIACOES = [
        'sim' => 'Fez sentido',
        'parte' => 'Fez sentido em parte',
        'nao' => 'Não fez sentido',
    ];

    protected $table = 'conciliacao_resultados';

    protected $fillable = [
        'tentativa',
        'nome',
        'concurso_atual',
        'concursos_novos',
        'resultado',
        'relatorio',
        'respostas',
        'avaliacao',
        'comentario',
    ];

    protected function casts(): array
    {
        return [
            'relatorio' => 'array',
            'respostas' => 'array',
        ];
    }
}
