@extends('rh::layout')

@section('titulo', 'Painel RH')
@section('migalha', 'Painel RH')
@section('titulo-tela', 'RH educacional')
@section('icone-tela', 'fa-users')
@section('lead', 'Servidores, lotação, quadro de horários, papéis temporários, contratações e eventos — um único módulo.')

@section('acoes-topo')
    <a class="botao icone" href="{{ url('/rh-educacional/servidores') }}" title="Servidores" aria-label="Servidores"><i aria-hidden="true" class="fa fa-id-badge"></i></a>
    <a class="botao claro icone" href="{{ url('/rh-educacional/lotacoes') }}" title="Lotações" aria-label="Lotações"><i aria-hidden="true" class="fa fa-building"></i></a>
    <a class="botao claro icone" href="{{ url('/intranet/educar_unifica_pessoa.php') }}" title="Unificar pessoas" aria-label="Unificar pessoas"><i aria-hidden="true" class="fa fa-compress"></i></a>
@endsection

@section('foco')
<div class="aviso-portal">
    <p><strong>Sobre o módulo RH educacional</strong><br>
    Gestão completa de servidores da rede municipal: cadastro funcional, lotações, afastamentos, documentos oficiais e integrações com diário e Educacenso. Os dados sincronizam automaticamente com o núcleo i-Educar (pmieducar.servidor, servidor_alocacao, servidor_afastamento).</p>
    <p style="margin-top:10px"><strong>Fluxo de cadastro:</strong> 1) Cadastrar servidor → 2) Criar lotação na escola → 3) Registrar afastamentos (se necessário) → 4) Anexar documentos → 5) Emitir declarações oficiais.</p>
</div>
@endsection

@section('conteudo')
<section class="numeros">
    <article>
        <div class="kpi-ico"><i class="fa fa-id-badge"></i></div>
        <span>Servidores</span>
        <strong>{{ number_format($contagens['servidores'], 0, ',', '.') }}</strong>
    </article>
    <article style="--tom:#0f766e">
        <div class="kpi-ico"><i class="fa fa-university"></i></div>
        <span>Escolas</span>
        <strong>{{ number_format($contagens['escolas'], 0, ',', '.') }}</strong>
    </article>
    @if(($contagens['turmas'] ?? 0) > 0 || ($contagens['fonte'] ?? '') === 'demo')
    <article style="--tom:#1d4ed8">
        <div class="kpi-ico"><i class="fa fa-users"></i></div>
        <span>Turmas</span>
        <strong>{{ number_format($contagens['turmas'], 0, ',', '.') }}</strong>
    </article>
    @endif
    <article style="--tom:#b86e00">
        <div class="kpi-ico"><i class="fa fa-database"></i></div>
        <span>Fonte</span>
        <strong style="font-size:1rem">{{ $contagens['fonte'] }}</strong>
    </article>
</section>

<section class="bloco">
    <h2><i class="fa fa-th-large"></i> Funções principais</h2>
    <ul class="atalhos">
        @foreach($atalhos as $a)
            <li>
                <a href="{{ url($a['url']) }}">
                    <i class="fa {{ $a['icone'] }}"></i>
                    <span>{{ $a['titulo'] }}<small>{{ $a['texto'] }}</small></span>
                </a>
            </li>
        @endforeach
    </ul>
</section>

<section class="bloco">
    <h2><i class="fa fa-info-circle"></i> O que cada função faz</h2>
    <div style="display:grid;gap:12px;max-width:900px">
        <article style="padding:12px;border-left:4px solid var(--cor);background:var(--clara);border-radius:8px">
            <h3 style="margin:0 0 6px;font-size:1rem;color:var(--cor)"><i class="fa fa-id-badge"></i> Servidores</h3>
            <p style="margin:0;color:var(--suave);line-height:1.5">Cadastro funcional vinculado à pessoa física. <strong>Impacto:</strong> Sem servidor cadastrado, não há lotação; sem lotação ativa, o servidor não aparece no escopo da escola para diário, turmas e frequência. Integra com Educacenso e permissões de acesso.</p>
        </article>

        <article style="padding:12px;border-left:4px solid #0f766e;background:color-mix(in srgb, #0f766e 8%, #fff);border-radius:8px">
            <h3 style="margin:0 0 6px;font-size:1rem;color:#0f766e"><i class="fa fa-building"></i> Lotações</h3>
            <p style="margin:0;color:var(--suave);line-height:1.5">Vínculo servidor × escola no ano letivo (carga horária, cargo, turno). <strong>Regra:</strong> Requer lotação ativa para o servidor aparecer no sistema da escola. Encerrar lotação marca data de saída e ativo=0.</p>
        </article>

        <article style="padding:12px;border-left:4px solid #b86e00;background:color-mix(in srgb, #b86e00 8%, #fff);border-radius:8px">
            <h3 style="margin:0 0 6px;font-size:1rem;color:#b86e00"><i class="fa fa-calendar-times-o"></i> Afastamentos</h3>
            <p style="margin:0;color:var(--suave);line-height:1.5">Licenças e afastamentos temporários (médica, maternidade, etc.). <strong>Impacto:</strong> Servidor afastado fica sinalizado e indisponível para novas atribuições. Use "registrar retorno" para concluir. <strong>Regra:</strong> Apenas um afastamento ativo sem retorno por vez.</p>
        </article>

        <article style="padding:12px;border-left:4px solid #9b2c2c;background:color-mix(in srgb, #9b2c2c 8%, #fff);border-radius:8px">
            <h3 style="margin:0 0 6px;font-size:1rem;color:#9b2c2c"><i class="fa fa-file-pdf-o"></i> Documentos</h3>
            <p style="margin:0;color:var(--suave);line-height:1.5">Emissão de declarações oficiais (vínculo, lotação, afastamento, ficha funcional) com cabeçalho institucional, QR code e validação. <strong>Uso:</strong> Acesse a ficha do servidor e clique no documento desejado. Anexos ficam no dossiê digital (não substitui protocolo da SME).</p>
        </article>
    </div>
</section>
@endsection
