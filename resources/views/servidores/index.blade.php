@extends('rh::layout')

@section('titulo', 'Servidores')
@section('migalha', 'Servidores')
@section('titulo-tela', 'Servidores')
@section('icone-tela', 'fa-id-badge')
@section('lead', 'Cadastro funcional da rede municipal — servidores ativos com lotação e dados do RH.')

@section('foco')
<div class="aviso-portal">
    <p><strong>Sobre servidores</strong><br>
    Cadastro funcional vinculado à pessoa física do núcleo i-Educar. Impacta lotação escolar, diário de classe, Educacenso e permissões de acesso às escolas. Sem lotação ativa, o servidor não aparece no escopo da escola.</p>
</div>
@endsection

@section('acoes-topo')
    @include('exportacao::partials.botoes-exportar', [
        'action' => url('/rh-educacional/servidores/exportar'),
        'formatos' => ['csv', 'xlsx', 'pdf'],
        'formatoPadrao' => 'csv',
        'campoExtra' => ['q' => $busca ?? ''],
    ])
    @if($podeGravar)
        <a href="{{ url('/rh-educacional/servidores/create') }}" class="botao icone" title="Novo servidor" aria-label="Novo servidor"><i aria-hidden="true" class="fa fa-plus"></i></a>
    @endif
    <form method="get" id="form-busca" style="display:flex;gap:8px">
        <input type="search" name="q" value="{{ $busca }}" placeholder="Buscar nome…" style="min-height:36px;padding:6px 10px;border:1px solid var(--linha);border-radius:8px;min-width:240px">
        <button type="submit" class="botao claro icone"><i aria-hidden="true" class="fa fa-search"></i></button>
    </form>
@endsection

@section('conteudo')
<section class="bloco">
    <h2><i class="fa fa-list"></i> Servidores ativos ({{ count($servidores) }})</h2>
    <div style="overflow-x:auto">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nome</th>
                    <th>Matrícula</th>
                    <th>Cargo</th>
                    <th>Escola</th>
                    <th>Carga</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($servidores as $s)
                    <tr>
                        <td>{{ $s['id'] }}</td>
                        <td><strong>{{ $s['nome'] }}</strong></td>
                        <td>{{ $s['matricula'] ?? '—' }}</td>
                        <td>{{ $s['cargo'] ?? '—' }}</td>
                        <td>{{ $s['escola'] ?? '—' }}</td>
                        <td>{{ $s['carga'] ?? '—' }}h</td>
                        <td>
                            <a href="{{ url('/rh-educacional/servidores/'.$s['id']) }}" class="botao claro" style="padding:4px 8px;font-size:.85rem">
                                <i class="fa fa-eye"></i> Ver
                            </a>
                            @if($podeGravar)
                                <a href="{{ url('/rh-educacional/servidores/'.$s['id'].'/edit') }}" class="botao claro" style="padding:4px 8px;font-size:.85rem">
                                    <i class="fa fa-edit"></i>
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Nenhum servidor no escopo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
