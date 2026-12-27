@extends('layouts.admin')

@section('title', 'Conciliação de edital')

@section('bare')
    @include('admin.conciliacao.abas')
    <iframe src="{{ route('conciliacao-admin.base') }}" title="Base de editais" class="w-full flex-1 border-0 bg-white" style="min-height: 70vh"></iframe>
@endsection
