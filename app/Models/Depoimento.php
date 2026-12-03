<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Depoimento extends Model
{
    public const LUGAR_TRANSFORMACAO = 'transformacao';
    public const LUGAR_METODO_ONE = 'metodo-one';
    public const LUGAR_ANTES_DA_OFERTA = 'antes-da-oferta';
    public const LUGAR_CARROSSEL = 'carrossel';

    // Ordem em que os lugares aparecem na página /mentoria.
    public const LUGARES = [
        self::LUGAR_TRANSFORMACAO => 'Depois da Transformação',
        self::LUGAR_METODO_ONE => 'Depois do Método ONE',
        self::LUGAR_ANTES_DA_OFERTA => 'Antes da oferta',
        self::LUGAR_CARROSSEL => 'Carrossel "Resultados de quem está na missão"',
    ];

    public const DICAS_LUGAR = [
        self::LUGAR_TRANSFORMACAO => 'Aparecem os 3 primeiros, lado a lado.',
        self::LUGAR_METODO_ONE => 'Aparecem os 3 primeiros, lado a lado.',
        self::LUGAR_ANTES_DA_OFERTA => 'Aparecem os 3 primeiros, lado a lado.',
        self::LUGAR_CARROSSEL => 'Aparecem todos, nesta ordem.',
    ];

    public const TIPO_PRINT = 'print';
    public const TIPO_FOTO = 'foto';

    public const TIPOS = [
        self::TIPO_PRINT => 'Print de conversa',
        self::TIPO_FOTO => 'Foto',
    ];

    protected $fillable = [
        'imagem_path',
        'lugar',
        'ordem',
        'tipo',
        'frase',
        'legenda',
        'exibir_no_site',
    ];

    protected function casts(): array
    {
        return [
            'ordem' => 'integer',
            'exibir_no_site' => 'boolean',
        ];
    }

    public function scopePublicos(Builder $query): Builder
    {
        return $query->where('exibir_no_site', true);
    }

    public function scopeOrdenado(Builder $query): Builder
    {
        return $query->orderBy('ordem')->orderBy('id');
    }

    public function imagemUrl(): string
    {
        return asset('storage/'.$this->imagem_path);
    }

    public function ehFoto(): bool
    {
        return $this->tipo === self::TIPO_FOTO;
    }
}
