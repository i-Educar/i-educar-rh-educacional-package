@extends('rh::layout')

@section('titulo', 'Lotações')
@section('migalha', 'Lotações')
@section('titulo-tela', 'Lotações')
@section('icone-tela', 'fa-building')
@section('lead', 'Vínculo servidor × escola no ano letivo')

@section('foco')
<div class="aviso-portal">
    <p><strong>Sobre lotações</strong><br>
    Lotação é o vínculo formal entre servidor e escola em determinado ano letivo. Define carga horária, turno e período. Sem lotação ativa, o servidor não aparece no escopo operacional da escola (diário, turmas, frequência). Encerrar uma lotação marca data de saída e ativo=0.</p>
</div>
@endsection

@section('acoes-topo')
    @include('exportacao::partials.botoes-exportar', [
        'action' => url('/rh-educacional/lotacoes/exportar'),
        'formatos' => ['csv', 'xlsx', 'pdf'],
        'formatoPadrao' => 'pdf',
    ])
    @if($podeGravar)
        <button type="button" class="botao icone" onclick="document.getElementById('modal-nova-lotacao').hidden=false" title="Nova lotação" aria-label="Nova lotação"><i aria-hidden="true" class="fa fa-plus"></i></button>
    @endif
@endsection

@section('conteudo')
<section class="bloco">
    <h2><i class="fa fa-list"></i> Lotações ({{ count($lotacoes) }})</h2>
    <div style="overflow-x:auto">
        <table>
            <thead>
                <tr>
                    <th>Servidor</th>
                    <th>Escola</th>
                    <th>Cargo</th>
                    <th>Matrícula</th>
                    <th>Início</th>
                    <th>Fim</th>
                    <th>Carga</th>
                    <th>Status</th>
                    @if($podeGravar)
                        <th>Ações</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($lotacoes as $lot)
                    <tr>
                        <td><strong>{{ $lot['servidor'] }}</strong></td>
                        <td>{{ $lot['escola'] }}</td>
                        <td>{{ $lot['cargo'] ?? '—' }}</td>
                        <td>{{ $lot['matricula'] ?? '—' }}</td>
                        <td>@soData($lot['inicio'])</td>
                        <td>@soData($lot['fim'])</td>
                        <td>{{ $lot['carga'] ?? '—' }}h</td>
                        <td><span class="badge {{ $lot['ativo'] ? 'ok' : 'warn' }}">{{ $lot['ativo'] ? 'Ativa' : 'Encerrada' }}</span></td>
                        @if($podeGravar)
                            <td>
                                @if($lot['ativo'])
                                    <form method="post" action="{{ url('/rh-educacional/lotacoes/'.$lot['id'].'/encerrar') }}" style="display:inline" onsubmit="return confirm('Encerrar esta lotação?')">
                                        @csrf
                                        <button type="submit" class="botao claro" style="padding:4px 8px;font-size:.85rem">
                                            <i class="fa fa-ban"></i> Encerrar
                                        </button>
                                    </form>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $podeGravar ? 9 : 8 }}">Nenhuma lotação registrada.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

@if($podeGravar)
<div class="buriti-modal-backdrop" id="modal-nova-lotacao" hidden>
    <div class="buriti-modal" style="width:min(600px,96vw)">
        <header>
            <h2><i class="fa fa-building"></i> Nova lotação</h2>
            <button type="button" onclick="this.closest('.buriti-modal-backdrop').hidden=true">
                <i class="fa fa-times"></i>
            </button>
        </header>
        <div class="buriti-modal-corpo">
            <form method="post" action="{{ url('/rh-educacional/lotacoes') }}" class="form-grid">
                @csrf
                
                <label class="col-wide">Servidor *
                    <select name="servidor_id" required>
                        <option value="">— Selecione —</option>
                        @foreach($servidores as $srv)
                            <option value="{{ $srv['id'] }}">{{ $srv['nome'] }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="col-wide">Escola *
                    <select name="escola_id" required>
                        <option value="">— Selecione —</option>
                        @foreach($escolas as $esc)
                            <option value="{{ $esc['cod'] }}">{{ $esc['nome'] }}</option>
                        @endforeach
                    </select>
                </label>

                <label>Cargo / função *
                    <input type="text" name="cargo" required placeholder="Ex.: Professor">
                </label>

                <label>Matrícula
                    <input type="text" name="matricula">
                </label>

                <label>Data de admissão
                    <input type="date" name="data_admissao" value="{{ date('Y-m-d') }}">
                </label>

                <label>Carga horária *
                    <input type="number" name="carga_horaria" min="1" max="60" value="40" required>
                </label>

                <label>Ano letivo
                    <input type="number" name="ano" min="2020" max="2030" value="{{ date('Y') }}">
                </label>

                <label>Período
                    <select name="periodo">
                        <option value="">—</option>
                        <option value="matutino">Matutino</option>
                        <option value="vespertino">Vespertino</option>
                        <option value="noturno">Noturno</option>
                        <option value="integral">Integral</option>
                    </select>
                </label>

                <label>Hora inicial
                    <input type="time" name="hora_inicial">
                </label>

                <label>Hora final
                    <input type="time" name="hora_final">
                </label>

                <div class="acoes">
                    <button type="button" class="botao claro" onclick="this.closest('.buriti-modal-backdrop').hidden=true">Cancelar</button>
                    <button type="submit" class="botao"><i class="fa fa-save"></i> Salvar</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
