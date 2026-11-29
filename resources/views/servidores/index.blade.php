@extends('rh::layout')

@section('titulo', 'Servidores')
@section('migalha', 'Servidores')
@section('titulo-tela', 'Servidores e perfis')
@section('icone-tela', 'fa-id-badge')
@section('lead', 'Cadastro funcional + perfil de acesso ao sistema. Filtre, abra a ficha e altere o perfil base ou conceda papel temporário.')

@section('acoes-topo')
    @include('exportacao::partials.botoes-exportar', [
        'action' => url('/rh-educacional/servidores/exportar'),
        'formatos' => ['csv', 'xlsx', 'pdf'],
        'formatoPadrao' => 'csv',
        'campoExtra' => ['q' => $filtros['q'] ?? ''],
    ])
    @if($podeGravar)
        <a href="{{ url('/rh-educacional/servidores/create') }}" class="botao icone" title="Novo servidor" aria-label="Novo servidor"><i aria-hidden="true" class="fa fa-plus"></i></a>
    @endif
@endsection

@section('conteudo')
<section class="bloco">
    <h2><i class="fa fa-filter"></i> Filtros</h2>
    <form method="get" action="{{ url('/rh-educacional/servidores') }}" class="form-grid">
        <label>Busca
            <input type="search" name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="Nome, código ou login…" autocomplete="off">
        </label>
        <label>Perfil de acesso
            <select name="perfil">
                <option value="">Todos</option>
                @foreach($tipos as $t)
                    <option value="{{ $t['id'] }}" @selected(($filtros['perfil'] ?? null) == $t['id'])>{{ $t['nome'] }}</option>
                @endforeach
            </select>
        </label>
        <label>Escola (lotação)
            <select name="escola_id">
                <option value="">Todas do escopo</option>
                @foreach($escolas as $e)
                    <option value="{{ $e['cod'] }}" @selected(($filtros['escola_id'] ?? null) == $e['cod'])>{{ $e['nome'] }}</option>
                @endforeach
            </select>
        </label>
        <label>Login no sistema
            <select name="acesso">
                <option value="" @selected(($filtros['acesso'] ?? '') === '')>Todos</option>
                <option value="com_login" @selected(($filtros['acesso'] ?? '') === 'com_login')>Com usuário ativo</option>
                <option value="sem_login" @selected(($filtros['acesso'] ?? '') === 'sem_login')>Sem usuário</option>
                <option value="login_inativo" @selected(($filtros['acesso'] ?? '') === 'login_inativo')>Usuário inativo</option>
            </select>
        </label>
        <label>Situação do servidor
            <select name="situacao">
                <option value="ativos" @selected(($filtros['situacao'] ?? 'ativos') === 'ativos')>Ativos</option>
                <option value="inativos" @selected(($filtros['situacao'] ?? '') === 'inativos')>Inativos</option>
                <option value="todos" @selected(($filtros['situacao'] ?? '') === 'todos')>Todos</option>
            </select>
        </label>
        <label>Lotação
            <select name="lotacao">
                <option value="" @selected(($filtros['lotacao'] ?? '') === '')>Todas</option>
                <option value="com" @selected(($filtros['lotacao'] ?? '') === 'com')>Com lotação ativa</option>
                <option value="sem" @selected(($filtros['lotacao'] ?? '') === 'sem')>Sem lotação ativa</option>
            </select>
        </label>
        @if(!empty($temPapeisTemporarios))
            <label>Papel temporário
                <select name="papel_temp">
                    <option value="" @selected(($filtros['papel_temp'] ?? '') === '')>Todos</option>
                    <option value="com" @selected(($filtros['papel_temp'] ?? '') === 'com')>Com papel vigente</option>
                    <option value="sem" @selected(($filtros['papel_temp'] ?? '') === 'sem')>Sem papel vigente</option>
                </select>
            </label>
        @endif
        <div class="acoes">
            <a class="botao claro" href="{{ url('/rh-educacional/servidores') }}">Limpar</a>
            <button type="submit" class="botao"><i class="fa fa-search"></i> Filtrar</button>
        </div>
    </form>
</section>

<section class="bloco">
    <h2><i class="fa fa-list"></i> Resultados ({{ count($servidores) }})</h2>
    <div style="overflow-x:auto">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nome</th>
                    <th>Login</th>
                    <th>Perfil base</th>
                    <th>Extras</th>
                    <th>Cargo / escola</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($servidores as $s)
                    <tr>
                        <td>{{ $s['id'] }}</td>
                        <td>
                            <strong>{{ $s['nome'] }}</strong>
                            @if(empty($s['ativo']))
                                <span class="badge fail">inativo</span>
                            @endif
                        </td>
                        <td>
                            @if(!empty($s['tem_usuario']))
                                <code>{{ $s['login'] ?? '—' }}</code>
                                @if(($s['usuario_ativo'] ?? true) === false)
                                    <span class="badge warn">login off</span>
                                @endif
                            @else
                                <span style="color:var(--suave)">sem usuário</span>
                            @endif
                        </td>
                        <td>
                            @if(!empty($s['perfil_nome']))
                                <span class="badge ok">{{ $s['perfil_nome'] }}</span>
                            @else
                                <span style="color:var(--suave)">—</span>
                            @endif
                        </td>
                        <td>
                            @if(($s['papeis_extras'] ?? 0) > 0)
                                <span class="badge warn">+{{ $s['papeis_extras'] }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            {{ $s['cargo'] ?? '—' }}
                            <small style="display:block;color:var(--suave)">{{ $s['escola'] ?? 'sem lotação' }}</small>
                        </td>
                        <td style="white-space:nowrap">
                            <a href="{{ url('/rh-educacional/servidores/'.$s['id']) }}" class="botao claro" style="padding:4px 8px;font-size:.85rem" title="Ficha">
                                <i class="fa fa-eye"></i>
                            </a>
                            <a href="{{ url('/rh-educacional/servidores/'.$s['id'].'/perfil') }}" class="botao" style="padding:4px 8px;font-size:.85rem" title="Perfis de acesso">
                                <i class="fa fa-user-plus"></i> Perfil
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Nenhum servidor com estes filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
