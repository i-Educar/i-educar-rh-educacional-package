@extends('rh::layout')

@section('titulo', 'Cessões e substituições')
@section('migalha', 'Cessões')
@section('titulo-tela', 'Cessões e substituições')
@section('icone-tela', 'fa-exchange')
@section('lead', 'Movimentações temporárias — alinhadas ao TR 5.1.4.')

@section('acoes-topo')
    <a class="botao icone" href="{{ url('/rh-educacional/servidores') }}" title="Servidores" aria-label="Servidores"><i aria-hidden="true" class="fa fa-id-badge"></i></a>
    <a class="botao claro icone" href="{{ url('/contratacoes-temporarias') }}" title="Contratações" aria-label="Contratações"><i aria-hidden="true" class="fa fa-file-text-o"></i></a>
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
