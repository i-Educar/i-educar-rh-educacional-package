@extends('rh::layout')

@section('titulo', 'Cessões e substituições')
@section('migalha', 'Cessões')
@section('titulo-tela', 'Cessões e substituições')
@section('icone-tela', 'fa-exchange')
@section('lead', 'Movimentações temporárias — alinhadas ao TR 5.1.4.')

@section('acoes-topo')
    <a class="botao" href="{{ url('/rh-educacional/servidores') }}"><i class="fa fa-id-badge"></i> Servidores</a>
    <a class="botao claro" href="{{ url('/contratacoes-temporarias') }}"><i class="fa fa-file-text-o"></i> Contratações</a>
@endsection

@section('conteudo')
<section class="bloco">
    <h2><i class="fa fa-exchange"></i> Movimentações</h2>
    <div style="overflow-x:auto">
        <table>
            <thead>
                <tr>
                    <th>Servidor</th>
                    <th>Origem</th>
                    <th>Destino</th>
                    <th>Tipo</th>
                    <th>Motivo</th>
                    <th>Período</th>
                </tr>
            </thead>
            <tbody>
                @foreach($cessoes as $c)
                    <tr>
                        <td>{{ $c['servidor'] }}</td>
                        <td>{{ $c['origem'] }}</td>
                        <td>{{ $c['destino'] }}</td>
                        <td><span class="badge warn">{{ $c['tipo'] }}</span></td>
                        <td>{{ $c['motivo'] }}</td>
                        <td>{{ $c['inicio'] }} → {{ $c['fim'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
