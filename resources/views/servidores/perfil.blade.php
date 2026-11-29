@extends('rh::layout')

@section('titulo', 'Perfil de acesso')
@section('migalha', 'Perfil')
@section('titulo-tela', 'Acesso — '.$servidor['nome'])
@section('icone-tela', 'fa-user-plus')
@section('lead', 'Processo completo: perfil base permanente, papéis temporários e histórico. O perfil base define menus e ACL; o temporário acumula sem substituir.')

@section('acoes-topo')
    <a href="{{ url('/rh-educacional/servidores/'.$servidor['id']) }}" class="botao claro icone" title="Ficha" aria-label="Ficha"><i aria-hidden="true" class="fa fa-id-badge"></i></a>
    <a href="{{ url('/rh-educacional/servidores') }}" class="botao claro icone" title="Lista" aria-label="Lista"><i aria-hidden="true" class="fa fa-arrow-left"></i></a>
@endsection

@section('foco')
@include('rh::partials.aviso-regra', [
    'titulo' => 'Como funciona o acesso',
    'texto' => '1) O servidor precisa de usuário no i-Educar (login). 2) O perfil base (tipo de usuário) define permissões permanentes. 3) Papéis temporários acumulam menus por prazo, sem mudar o base. 4) Toda mudança de base fica no histórico do RH.',
    'impacto' => 'Altera imediatamente o que a pessoa vê no painel e nos menus após limpeza de cache.',
    'regra' => 'Somente administrador atribui perfil de nível admin. Papel temporário exige data final.',
    'icone' => 'fa-user-plus',
])
@endsection

@section('conteudo')
<section class="numeros">
    <article>
        <div class="kpi-ico"><i class="fa fa-id-badge"></i></div>
        <span>Servidor</span>
        <strong style="font-size:1rem">#{{ $servidor['id'] }}</strong>
    </article>
    <article style="--tom:{{ !empty($perfil['tem_usuario']) ? '#0f766e' : '#b86e00' }}">
        <div class="kpi-ico"><i class="fa fa-key"></i></div>
        <span>Login</span>
        <strong style="font-size:1rem">{{ $perfil['login'] ?? (!empty($perfil['tem_usuario']) ? 'sem matrícula' : 'não criado') }}</strong>
    </article>
    <article style="--tom:#1d4ed8">
        <div class="kpi-ico"><i class="fa fa-shield"></i></div>
        <span>Perfil base</span>
        <strong style="font-size:1rem">{{ $perfil['perfil_nome'] ?? '—' }}</strong>
    </article>
    <article style="--tom:#b86e00">
        <div class="kpi-ico"><i class="fa fa-clock-o"></i></div>
        <span>Extras vigentes</span>
        <strong>{{ count($perfil['extras'] ?? []) }}</strong>
    </article>
</section>

@if(empty($perfil['tem_usuario']))
<section class="bloco" style="border-top-color:var(--ambar)">
    <h2><i class="fa fa-exclamation-triangle"></i> Ainda sem usuário de acesso</h2>
    <p style="margin:0 0 12px;color:var(--suave);line-height:1.5">
        Este servidor existe no RH, mas não tem registro em <code>pmieducar.usuario</code>.
        Crie o login no cadastro de usuários do núcleo (matrícula + senha + tipo) e volte aqui para gerenciar o perfil.
    </p>
    <div class="acoes-tela" style="justify-content:flex-start">
        <a class="botao" href="{{ $urlUsuarioNucleo }}" target="_blank" rel="noopener">
            <i class="fa fa-external-link"></i> Criar usuário no i-Educar
        </a>
        <a class="botao claro" href="{{ url('/papeis-temporarios/nova') }}">Papéis temporários (lista geral)</a>
    </div>
</section>
@else
<section class="bloco">
    <h2><i class="fa fa-shield"></i> Situação atual</h2>
    <dl style="display:grid;grid-template-columns:auto 1fr;gap:8px 16px;max-width:720px">
        <dt><strong>Usuário</strong></dt>
        <dd>
            ativo={{ !empty($perfil['usuario_ativo']) ? 'sim' : 'não' }}
            · <a href="{{ $urlUsuarioDetalhe }}" target="_blank" rel="noopener">detalhe no núcleo</a>
        </dd>
        <dt><strong>Perfil base</strong></dt>
        <dd>{{ $perfil['perfil_nome'] ?? '—' }} @if($perfil['perfil_nivel'] ?? null)<small>(nível {{ $perfil['perfil_nivel'] }})</small>@endif</dd>
        <dt><strong>Login</strong></dt>
        <dd><code>{{ $perfil['login'] ?? '—' }}</code></dd>
        <dt><strong>Extras</strong></dt>
        <dd>
            @forelse($perfil['extras'] as $ex)
                <span class="badge warn">{{ $ex['perfil_nome'] }}@if(!empty($ex['fim'])) até {{ \Illuminate\Support\Carbon::parse($ex['fim'])->format('d/m/Y') }}@endif</span>
            @empty
                nenhum papel temporário vigente
            @endforelse
        </dd>
    </dl>
</section>

@if($podeGravar)
<section class="bloco">
    <h2><i class="fa fa-exchange"></i> 1. Alterar perfil base (permanente)</h2>
    <p style="margin:0 0 12px;color:var(--suave)">Substitui o tipo de usuário no núcleo. Use quando a função da pessoa mudou de fato (ex.: professor → secretário escolar).</p>
    <form method="post" action="{{ url('/rh-educacional/servidores/'.$servidor['id'].'/perfil') }}" class="form-grid">
        @csrf
        <label>Novo perfil base *
            <select name="ref_cod_tipo_usuario" required>
                <option value="">Selecione…</option>
                @foreach($tipos as $t)
                    <option value="{{ $t['id'] }}" @selected(($perfil['perfil_id'] ?? null) == $t['id'])>
                        {{ $t['nome'] }} (nível {{ $t['nivel'] }})
                    </option>
                @endforeach
            </select>
        </label>
        <label class="col-wide">Motivo (auditoria)
            <input type="text" name="motivo" maxlength="500" placeholder="Ex.: remanejamento para secretaria da EMEB Centro">
        </label>
        <div class="acoes">
            <button type="submit" class="botao" onclick="return confirm('Alterar o perfil base permanente deste usuário?')">
                <i class="fa fa-check"></i> Salvar perfil base
            </button>
        </div>
    </form>
</section>

@if(!empty($temPapeisTemporarios))
<section class="bloco">
    <h2><i class="fa fa-clock-o"></i> 2. Conceder papel temporário (acúmulo)</h2>
    <p style="margin:0 0 12px;color:var(--suave)">Mantém o perfil base e adiciona menus/ACL por prazo. Revogação automática na data final.</p>
    <form method="post" action="{{ url('/rh-educacional/servidores/'.$servidor['id'].'/perfil/temporario') }}" class="form-grid">
        @csrf
        <label>Perfil adicional *
            <select name="ref_cod_tipo_usuario" required>
                <option value="">Selecione…</option>
                @foreach($tipos as $t)
                    @if(($perfil['perfil_id'] ?? null) != $t['id'])
                        <option value="{{ $t['id'] }}">{{ $t['nome'] }}</option>
                    @endif
                @endforeach
            </select>
        </label>
        <label>Escola (opcional)
            <select name="ref_cod_escola">
                <option value="">Rede / sem vínculo</option>
                @foreach($escolas as $e)
                    <option value="{{ $e['cod'] }}">{{ $e['nome'] }}</option>
                @endforeach
            </select>
        </label>
        <label>Início *
            <input type="date" name="inicio_em" value="{{ now()->format('Y-m-d') }}" required>
        </label>
        <label>Fim *
            <input type="date" name="fim_em" required>
        </label>
        <label class="col-wide">Motivo
            <input type="text" name="motivo" maxlength="500" placeholder="Ex.: cobertura de férias da secretaria">
        </label>
        <div class="acoes">
            <a class="botao claro" href="{{ url('/papeis-temporarios') }}" target="_blank" rel="noopener">Ver vigências gerais</a>
            <button type="submit" class="botao"><i class="fa fa-plus"></i> Conceder temporário</button>
        </div>
    </form>
</section>
@endif
@endif
@endif

<section class="bloco">
    <h2><i class="fa fa-history"></i> Histórico de alterações</h2>
    @if(empty($perfil['historico']))
        <p style="margin:0;color:var(--suave)">Nenhuma alteração registrada pelo RH ainda.</p>
    @else
        <div style="overflow-x:auto">
            <table>
                <thead>
                    <tr>
                        <th>Quando</th>
                        <th>Modo</th>
                        <th>De</th>
                        <th>Para</th>
                        <th>Motivo</th>
                        <th>Autor</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($perfil['historico'] as $h)
                        <tr>
                            <td>{{ $h['quando'] }}</td>
                            <td><span class="badge {{ $h['modo'] === 'temporario' ? 'warn' : 'ok' }}">{{ $h['modo'] }}</span></td>
                            <td>{{ $h['anterior'] ?? '—' }}</td>
                            <td>{{ $h['novo'] }}</td>
                            <td>{{ $h['motivo'] ?: '—' }}</td>
                            <td>{{ $h['autor'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
