@extends('rh::layout')

@section('titulo', 'Servidor')
@section('migalha', 'Servidor #'.$servidor['id'])
@section('titulo-tela', $servidor['nome'])
@section('icone-tela', 'fa-id-badge')
@section('lead', 'Ficha funcional completa')

@section('acoes-topo')
    <a href="{{ url('/rh-educacional/servidores/'.$servidor['id'].'/perfil') }}" class="botao icone" title="Perfis de acesso" aria-label="Perfis de acesso"><i aria-hidden="true" class="fa fa-user-plus"></i></a>
    @if($podeGravar)
        <a href="{{ url('/rh-educacional/servidores/'.$servidor['id'].'/edit') }}" class="botao claro icone" title="Editar" aria-label="Editar"><i aria-hidden="true" class="fa fa-edit"></i></a>
        <form method="post" action="{{ url('/rh-educacional/servidores/'.$servidor['id']) }}" style="display:inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="botao claro icone" onclick="return confirm('Desativar este servidor? Esta ação marca ativo=0.')" title="Desativar" aria-label="Desativar"><i aria-hidden="true" class="fa fa-ban"></i></button>
        </form>
    @endif
    <a href="{{ url('/rh-educacional/servidores') }}" class="botao claro icone" title="Voltar" aria-label="Voltar"><i aria-hidden="true" class="fa fa-arrow-left"></i></a>
@endsection

@section('foco')
@include('rh::partials.aviso-regra', [
    'titulo' => 'Ficha do servidor',
    'texto' => 'Cadastro funcional vinculado à pessoa física. Use esta ficha para editar dados, acompanhar lotações/afastamentos, anexar arquivos e emitir declarações.',
    'impacto' => 'Altera disponibilidade na escola, diário, Educacenso e documentos oficiais emitidos.',
    'regra' => 'Desativar marca ativo=0 (soft-delete). Lotações e afastamentos continuam no histórico.',
    'icone' => 'fa-id-badge',
])
@endsection

@section('conteudo')
<div class="bloco">
    <h2><i class="fa fa-user"></i> Dados funcionais</h2>
    <dl style="display:grid;grid-template-columns:auto 1fr;gap:8px 16px;max-width:600px">
        <dt><strong>ID funcional</strong></dt>
        <dd>{{ $servidor['id'] }}</dd>

        <dt><strong>Nome</strong></dt>
        <dd>{{ $servidor['nome'] }}</dd>

        <dt><strong>CPF</strong></dt>
        <dd>{{ $servidor['cpf'] ? preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $servidor['cpf']) : '—' }}</dd>

        <dt><strong>Sexo</strong></dt>
        <dd>{{ $servidor['sexo'] === 'M' ? 'Masculino' : ($servidor['sexo'] === 'F' ? 'Feminino' : '—') }}</dd>

        <dt><strong>Data de nascimento</strong></dt>
        <dd>@soData($servidor['data_nasc'])</dd>

        <dt><strong>Carga horária</strong></dt>
        <dd>{{ \iEducar\Packages\BuritiRhEducacional\Support\CargaHoraria::semanalRotulo($servidor['carga_horaria'] ?? null) }}</dd>

        <dt><strong>Situação</strong></dt>
        <dd><span class="badge {{ $servidor['ativo'] ? 'ok' : 'fail' }}">{{ $servidor['ativo'] ? 'Ativo' : 'Inativo' }}</span></dd>

        <dt><strong>Cadastro</strong></dt>
        <dd>@dataAbs($servidor['data_cadastro'])</dd>

        @if(!empty($perfil))
            <dt><strong>Perfil de acesso</strong></dt>
            <dd>
                @if(!empty($perfil['tem_usuario']))
                    {{ $perfil['perfil_nome'] ?? '—' }}
                    @if(($perfil['extras'] ?? []) !== [])
                        <span class="badge warn">+{{ count($perfil['extras']) }} temporário(s)</span>
                    @endif
                    · <a href="{{ url('/rh-educacional/servidores/'.$servidor['id'].'/perfil') }}">gerenciar</a>
                @else
                    <span style="color:var(--suave)">sem usuário</span>
                    · <a href="{{ url('/rh-educacional/servidores/'.$servidor['id'].'/perfil') }}">criar / vincular</a>
                @endif
            </dd>
        @endif
    </dl>
</div>

<div class="bloco">
    <h2><i class="fa fa-building"></i> Lotações ({{ count($servidor['lotacoes']) }})</h2>
    @if(count($servidor['lotacoes']) > 0)
        <div style="overflow-x:auto">
            <table>
                <thead>
                    <tr>
                        <th>Escola</th>
                        <th>Cargo</th>
                        <th>Matrícula</th>
                        <th>Início</th>
                        <th>Fim</th>
                        <th>Carga</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($servidor['lotacoes'] as $lot)
                        <tr>
                            <td>{{ $lot['escola'] }}</td>
                            <td>{{ $lot['cargo'] ?? '—' }}</td>
                            <td>{{ $lot['matricula'] ?? '—' }}</td>
                            <td>@soData($lot['inicio'])</td>
                            <td>@soData($lot['fim'])</td>
                            <td>{{ $lot['carga'] ?? '—' }}</td>
                            <td><span class="badge {{ $lot['ativo'] ? 'ok' : 'warn' }}">{{ $lot['ativo'] ? 'Ativa' : 'Encerrada' }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p style="color:var(--suave);font-style:italic">Nenhuma lotação registrada.</p>
    @endif
</div>

<div class="bloco">
    <h2><i class="fa fa-calendar-times-o"></i> Afastamentos ({{ count($servidor['afastamentos']) }})</h2>
    @if(count($servidor['afastamentos']) > 0)
        <div style="overflow-x:auto">
            <table>
                <thead>
                    <tr>
                        <th>Motivo</th>
                        <th>Data de saída</th>
                        <th>Data de retorno</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($servidor['afastamentos'] as $afa)
                        <tr>
                            <td>{{ $afa['motivo'] }}</td>
                            <td>@soData($afa['data_saida'])</td>
                            <td>@if($afa['data_retorno']) @soData($afa['data_retorno']) @else Em andamento @endif</td>
                            <td><span class="badge {{ $afa['ativo'] ? 'warn' : 'ok' }}">{{ $afa['ativo'] && !$afa['data_retorno'] ? 'Afastado' : 'Concluído' }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p style="color:var(--suave);font-style:italic">Nenhum afastamento registrado.</p>
    @endif
</div>

<div class="bloco">
    <h2><i class="fa fa-paperclip"></i> Anexos ({{ count($anexos ?? []) }})</h2>
    @include('rh::partials.aviso-regra', [
        'titulo' => 'Arquivos do dossiê',
        'texto' => 'PDF, JPG, PNG ou DOCX até 10 MB. Ficam no dossiê digital do servidor (storage interno).',
        'impacto' => 'Não substitui protocolo oficial da SME; serve de evidência no RH escolar.',
        'icone' => 'fa-paperclip',
        'cor' => '#0f766e',
    ])
    @if(($podeGravar ?? false))
        <form method="post" action="{{ url('/rh-educacional/servidores/'.$servidor['id'].'/anexos') }}" enctype="multipart/form-data" class="form-grid" style="margin-bottom:16px">
            @csrf
            <label>Título
                <input type="text" name="titulo" required maxlength="180" placeholder="Ex.: Atestado médico — mar/2026">
            </label>
            <label>Tipo
                <select name="tipo">
                    <option value="documento">Documento</option>
                    <option value="contrato">Contrato</option>
                    <option value="atestado">Atestado</option>
                    <option value="afastamento">Afastamento</option>
                    <option value="outro">Outro</option>
                </select>
            </label>
            <label>Arquivo
                <input type="file" name="arquivo" required accept=".pdf,.jpg,.jpeg,.png,.docx,application/pdf,image/*">
            </label>
            <div style="align-self:end">
                <button type="submit" class="botao"><i class="fa fa-upload"></i> Anexar</button>
            </div>
        </form>
    @endif
    @if(!empty($anexos))
        <div style="overflow-x:auto">
            <table>
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Tipo</th>
                        <th>Tamanho</th>
                        <th>Enviado em</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($anexos as $ax)
                        <tr>
                            <td>{{ $ax['titulo'] }}</td>
                            <td>{{ $ax['tipo'] }}</td>
                            <td>{{ number_format(($ax['tamanho'] ?? 0) / 1024, 1, ',', '.') }} KB</td>
                            <td>@dataAbs($ax['uploaded_at'] ?? null)</td>
                            <td style="white-space:nowrap">
                                <a class="botao claro" href="{{ url('/rh-educacional/servidores/'.$servidor['id'].'/anexos/'.$ax['id'].'/download') }}"><i class="fa fa-download"></i></a>
                                @if($podeGravar ?? false)
                                    <form method="post" action="{{ url('/rh-educacional/servidores/'.$servidor['id'].'/anexos/'.$ax['id']) }}" style="display:inline" onsubmit="return confirm('Excluir este anexo?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="botao claro"><i class="fa fa-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p style="color:var(--suave);font-style:italic">Nenhum anexo neste dossiê.</p>
    @endif
</div>

<div class="bloco">
    <h2><i class="fa fa-file-pdf-o"></i> Documentos oficiais</h2>
    @include('rh::partials.aviso-regra', [
        'titulo' => 'Emissão com fila de assinaturas',
        'texto' => 'Após informar os responsáveis, o documento entra em emissão e só fica disponível para download quando todas as assinaturas forem concluídas.',
        'impacto' => 'Não há PDF final imediato; o pedido fica em /assinatura-digital até o ciclo fechar.',
        'icone' => 'fa-pencil-square-o',
        'cor' => '#7f1d1d',
    ])
    @php
        $documentosCargos = $documentosCargos ?? [];
        $documentosAssinantes = $documentosAssinantes ?? [];
        $documentosEmissao = $documentosEmissao ?? [];
        $tiposDocumento = [
            'vinculo' => ['icone' => 'fa-file-pdf-o', 'titulo' => 'Declaração de vínculo', 'descricao' => 'Atesta vínculo funcional ativo'],
            'lotacao' => ['icone' => 'fa-building', 'titulo' => 'Comprovante de lotação', 'descricao' => 'Lista lotações ativas'],
            'afastamento' => ['icone' => 'fa-calendar-times-o', 'titulo' => 'Declaração de afastamento', 'descricao' => 'Histórico de licenças'],
            'ficha' => ['icone' => 'fa-id-card-o', 'titulo' => 'Ficha funcional resumida', 'descricao' => 'Dados + histórico completo'],
        ];
    @endphp

    <h3 style="margin:4px 0 8px;font-size:1rem"><i class="fa fa-hourglass-half"></i> Documentos em emissão / emitidos</h3>
    @if(count($documentosEmissao) > 0)
        <div class="tabela-wrap" style="margin-bottom:16px">
            <table>
                <thead>
                    <tr>
                        <th>Pedido</th>
                        <th>Documento</th>
                        <th>Status</th>
                        <th>Criado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($documentosEmissao as $doc)
                        <tr>
                            <td>#{{ $doc['id'] }}</td>
                            <td>{{ $doc['titulo'] }}</td>
                            <td>
                                @if($doc['pode_baixar'])
                                    <span class="badge ok">{{ $doc['status_rotulo'] }}</span>
                                @else
                                    <span class="badge warn">{{ $doc['status_rotulo'] }}</span>
                                @endif
                            </td>
                            <td>{{ $doc['criado_em'] ?? '—' }}</td>
                            <td style="white-space:nowrap">
                                <a class="botao sm claro" href="{{ $doc['url'] }}"><i class="fa fa-external-link"></i> Acompanhar</a>
                                @if($doc['pode_baixar'])
                                    <a class="botao sm" href="{{ url('/assinatura-digital/pedidos/'.$doc['id'].'/baixar') }}"><i class="fa fa-download"></i> PDF</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p style="color:var(--suave);font-style:italic;margin-bottom:16px">Nenhum documento em emissão para este servidor.</p>
    @endif

    <p style="color:var(--suave);margin-bottom:8px">Escolha o documento e defina quem assina cada posição. O sistema envia à fila; o PDF final só aparece depois das assinaturas.</p>
    <div style="margin:0 0 12px;padding:10px 12px;border:1px solid var(--linha);border-radius:12px;background:#f8fafc;">
        <strong style="display:block;margin-bottom:4px">Assinantes elegíveis</strong>
        <small style="color:var(--suave)">Servidores com acesso ao módulo de documentos/RH. Cada cargo precisa de um responsável.</small>
        <div style="margin-top:8px;display:grid;gap:4px;">
            @forelse($documentosAssinantes as $assinante)
                <div style="font-size:.92rem">{{ $assinante['rotulo'] }}</div>
            @empty
                <div style="color:#b91c1c;font-size:.92rem">Nenhum servidor com acesso ao módulo foi encontrado.</div>
            @endforelse
        </div>
    </div>
    <form method="post" action="{{ url('/rh-educacional/servidores/'.$servidor['id'].'/documentos') }}" class="form-grid">
        @csrf
        <input type="hidden" name="formato" value="pdf">
        <label class="col-wide">Documento
            <select name="tipo" required>
                @foreach($tiposDocumento as $valor => $meta)
                    <option value="{{ $valor }}">{{ $meta['titulo'] }} — {{ $meta['descricao'] }}</option>
                @endforeach
            </select>
        </label>
        @foreach($documentosCargos as $idx => $cargo)
            <label>{{ $cargo }}
                <select name="signer_{{ $idx }}" required>
                    <option value="">Selecione quem assina</option>
                    @foreach($documentosAssinantes as $assinante)
                        <option value="{{ $assinante['id'] }}">{{ $assinante['rotulo'] }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
        <div class="col-wide" style="display:flex;justify-content:flex-end;align-items:center;gap:10px">
            <small style="color:var(--suave);margin-right:auto">Envia à fila de assinaturas. O PDF oficial não é liberado nesta etapa.</small>
            <button type="submit" class="botao" @if($documentosAssinantes === []) disabled @endif>
                <i class="fa fa-send"></i> Enviar para assinatura
            </button>
        </div>
    </form>
</div>
@endsection
