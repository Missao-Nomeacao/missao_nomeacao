@extends('conciliacao.app', [
    'perfil' => 'admin',
    'urls' => [
        'dados' => route('conciliacao-admin.dados'),
        'regras' => route('conciliacao-admin.regras'),
        'edital' => route('conciliacao-admin.editais.salvar', ['codigo' => '__ID__']),
    ],
])

@section('title', 'Base de editais')
