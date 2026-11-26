@extends('rh::layout')

@section('titulo', 'Auditoria RH')
@section('migalha', 'Auditoria')
@section('titulo-tela', 'Auditoria RH')
@section('icone-tela', 'fa-history')
@section('lead', 'Rastro de acessos e alterações do shell RH (administradores).')

@section('conteudo')
<section class="bloco">
    <h2><i class="fa fa-history"></i> Eventos recentes</h2>
    <table>
        <thead>
            <tr><th>Quando</th><th>Ação</th><th>Autor</th></tr>
        </thead>
        <tbody>
            @foreach($itens as $i)
                <tr>
                    <td>{{ $i['quando'] }}</td>
                    <td>{{ $i['acao'] }}</td>
                    <td>{{ $i['autor'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
@endsection
