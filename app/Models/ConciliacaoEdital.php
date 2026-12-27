<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConciliacaoEdital extends Model
{
    protected $table = 'conciliacao_editais';

    protected $fillable = [
        'codigo',
        'dados',
    ];

    protected function casts(): array
    {
        return [
            'dados' => 'array',
        ];
    }

    /** O aluno não recebe rascunho nem os campos de auditoria. */
    public function paraAluno(): ?array
    {
        if (! empty($this->dados['rasc'])) {
            return null;
        }

        return array_diff_key($this->dados, array_flip(['aud', 'conf', 'fonte', 'plan', 'soltos']));
    }
}
