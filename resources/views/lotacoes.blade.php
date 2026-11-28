@extends('rh::layout')

@section('titulo', 'Lotações')
@section('migalha', 'Lotações')
@section('titulo-tela', 'Lotações')
@section('icone-tela', 'fa-building')
@section('lead', 'Vínculo servidor × escola — filtrado pelo escopo de escolas do seu perfil.')

@section('acoes-topo')
    @include('exportacao::partials.botoes-exportar', [
        'action' => url('/rh-educacional/lotacoes/exportar'),
        'formatos' => ['pdf', 'xlsx', 'csv'],
        'opcoes' => [
            ['value' => 'lista', 'label' => 'Lotações atuais'],
        ],
        'tituloModal' => 'Download — Lotações',
    ])
    <a class="botao claro icone" href="{{ url('/rh-educacional/servidores') }}" title="Servidores" aria-label="Servidores"><i aria-hidden="true" class="fa fa-id-badge"></i></a>
    <a class="botao claro icone" href="{{ url('/horario-automatico') }}" title="Quadro de horários" aria-label="Quadro de horários"><i aria-hidden="true" class="fa fa-calendar"></i></a>
@endsection

@section('conteudo')
<section class="bloco">
    <h2><i class="fa fa-list"></i> Situação atual</h2>
    <div style="overflow-x:auto">
        <table>
            <thead>
                <tr>
                    <th>Servidor</th>
                    <th>Escola</th>
                    <th>Cargo</th>
                    <th>Início</th>
                    <th>Fim</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($lotacoes as $l)
                    <tr>
                        <td>{{ $l['servidor'] }}</td>
                        <td>{{ $l['escola'] }}</td>
                        <td>{{ $l['cargo'] }}</td>
                        <td>{{ $l['inicio'] }}</td>
                        <td>{{ $l['fim'] ?? '—' }}</td>
                        <td>
                            @if(($l['status'] ?? '') === 'ativa')
                                <span class="badge ok">ativa</span>
                            @elseif(str_contains((string) ($l['status'] ?? ''), 'cessão'))
                                <span class="badge warn">{{ $l['status'] }}</span>
                            @else
                                <span class="badge">{{ $l['status'] }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Nenhuma lotação no seu escopo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
