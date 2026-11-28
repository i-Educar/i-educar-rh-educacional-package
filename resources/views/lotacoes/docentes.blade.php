@extends('rh::layout')

@section('titulo', 'Docentes em turma')
@section('migalha', 'Docentes em turma')
@section('titulo-tela', 'Docentes em turma')
@section('icone-tela', 'fa-graduation-cap')
@section('lead', 'Professores com vínculo em turma no ano letivo '.$ano)

@section('foco')
<div class="aviso-portal">
    <p><strong>Fonte do contador do painel.</strong><br>
    Lista distinta de servidores em <code>modules.professor_turma</code> no ano {{ $ano }} — o mesmo critério do indicador «Docentes em turma».</p>
</div>
@endsection

@section('acoes-topo')
    <a class="botao claro" href="{{ url('/rh-educacional/lotacoes') }}"><i class="fa fa-building"></i> Lotações</a>
    <a class="botao claro" href="{{ url('/rh-educacional/servidores') }}"><i class="fa fa-id-badge"></i> Servidores</a>
@endsection

@section('conteudo')
<section class="bloco">
    <h2><i class="fa fa-graduation-cap"></i> Docentes ({{ count($docentes) }}) · {{ $ano }}</h2>
    <div style="overflow-x:auto">
        <table>
            <thead>
                <tr>
                    <th>Servidor</th>
                    <th>Turmas</th>
                    <th>Vínculos</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($docentes as $d)
                    <tr>
                        <td><strong>{{ $d['nome'] }}</strong></td>
                        <td>{{ $d['turmas'] }}</td>
                        <td>{{ $d['turmas_nomes'] !== '' ? $d['turmas_nomes'] : '—' }}</td>
                        <td>
                            <a class="botao claro" style="padding:4px 8px;font-size:.85rem"
                               href="{{ url('/rh-educacional/servidores/'.$d['servidor_id']) }}">
                                Abrir
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">Nenhum docente com vínculo em turma no ano {{ $ano }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
