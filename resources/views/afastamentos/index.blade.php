@extends('rh::layout')

@section('titulo', 'Afastamentos')
@section('migalha', 'Afastamentos')
@section('titulo-tela', 'Afastamentos e licenças')
@section('icone-tela', 'fa-calendar-times-o')
@section('lead', 'Registro de licenças e afastamentos temporários')

@section('foco')
<div class="aviso-portal">
    <p><strong>Sobre afastamentos</strong><br>
    Afastamento registra licenças (médica, maternidade, etc.) com data de saída e retorno. Enquanto ativo (sem data de retorno preenchida), o servidor fica sinalizado como afastado. Use a função "registrar retorno" para concluir o afastamento. Impacta disponibilidade para substituição e diário.</p>
    <p style="margin-top:8px"><strong>Regra:</strong> Apenas um afastamento ativo sem retorno por vez.</p>
</div>
@endsection

@section('acoes-topo')
    @if($podeGravar)
        <button type="button" class="botao icone" onclick="document.getElementById('modal-novo-afastamento').hidden=false" title="Registrar afastamento" aria-label="Registrar afastamento"><i aria-hidden="true" class="fa fa-plus"></i></button>
    @endif
@endsection

@section('conteudo')
<section class="bloco">
    <h2><i class="fa fa-list"></i> Afastamentos ({{ count($afastamentos) }})</h2>
    <div style="overflow-x:auto">
        <table>
            <thead>
                <tr>
                    <th>Servidor</th>
                    <th>Motivo</th>
                    <th>Data de saída</th>
                    <th>Data de retorno</th>
                    <th>Status</th>
                    @if($podeGravar)
                        <th>Ações</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($afastamentos as $afa)
                    <tr>
                        <td><strong>{{ $afa['servidor'] }}</strong></td>
                        <td>{{ $afa['motivo'] }}</td>
                        <td>@soData($afa['data_saida'])</td>
                        <td>
                            @if($afa['data_retorno'])
                                @soData($afa['data_retorno'])
                            @else
                                <span style="color:var(--ambar);font-weight:600">Em andamento</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $afa['ativo'] && !$afa['data_retorno'] ? 'warn' : 'ok' }}">
                                {{ $afa['ativo'] && !$afa['data_retorno'] ? 'Afastado' : 'Concluído' }}
                            </span>
                        </td>
                        @if($podeGravar)
                            <td>
                                @if($afa['ativo'] && !$afa['data_retorno'])
                                    <button type="button" class="botao claro" style="padding:4px 8px;font-size:.85rem" onclick="abrirModalRetorno({{ $afa['id'] }})">
                                        <i class="fa fa-check"></i> Registrar retorno
                                    </button>
                                @endif
                                <form method="post" action="{{ url('/rh-educacional/afastamentos/'.$afa['id']) }}" style="display:inline" onsubmit="return confirm('Remover este afastamento?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="botao claro" style="padding:4px 8px;font-size:.85rem">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $podeGravar ? 6 : 5 }}">Nenhum afastamento registrado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

@if($podeGravar)
<div class="buriti-modal-backdrop" id="modal-novo-afastamento" hidden>
    <div class="buriti-modal" style="width:min(500px,96vw)">
        <header>
            <h2><i class="fa fa-calendar-times-o"></i> Registrar afastamento</h2>
            <button type="button" onclick="this.closest('.buriti-modal-backdrop').hidden=true">
                <i class="fa fa-times"></i>
            </button>
        </header>
        <div class="buriti-modal-corpo">
            <form method="post" action="{{ url('/rh-educacional/afastamentos') }}" class="form-grid">
                @csrf
                
                <label class="col-wide">Servidor *
                    <select name="servidor_id" required>
                        <option value="">— Selecione —</option>
                        @foreach($servidores as $srv)
                            <option value="{{ $srv['id'] }}">{{ $srv['nome'] }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="col-wide">Motivo do afastamento *
                    <select name="motivo_id" required>
                        <option value="">— Selecione —</option>
                        @foreach($motivos as $mot)
                            <option value="{{ $mot['id'] }}">{{ $mot['nome'] }}</option>
                        @endforeach
                    </select>
                </label>

                <label>Data de saída *
                    <input type="date" name="data_saida" value="{{ date('Y-m-d') }}" required>
                </label>

                <label>Data de retorno previsto
                    <input type="date" name="data_retorno">
                </label>

                <div class="col-wide" style="background:var(--clara);padding:10px;border-radius:8px;font-size:.9rem;color:var(--suave)">
                    <p style="margin:0"><i class="fa fa-info-circle"></i> <strong>Importante:</strong> Deixe o retorno em branco se ainda não houver previsão. Você pode registrar o retorno posteriormente.</p>
                </div>

                <div class="acoes">
                    <button type="button" class="botao claro" onclick="this.closest('.buriti-modal-backdrop').hidden=true">Cancelar</button>
                    <button type="submit" class="botao"><i class="fa fa-save"></i> Salvar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="buriti-modal-backdrop" id="modal-registrar-retorno" hidden>
    <div class="buriti-modal" style="width:min(400px,96vw)">
        <header>
            <h2><i class="fa fa-check"></i> Registrar retorno</h2>
            <button type="button" onclick="this.closest('.buriti-modal-backdrop').hidden=true">
                <i class="fa fa-times"></i>
            </button>
        </header>
        <div class="buriti-modal-corpo">
            <form method="post" id="form-retorno" class="form-grid">
                @csrf
                @method('PUT')
                
                <label class="col-wide">Data de retorno *
                    <input type="date" name="data_retorno" value="{{ date('Y-m-d') }}" required>
                </label>

                <div class="acoes">
                    <button type="button" class="botao claro" onclick="this.closest('.buriti-modal-backdrop').hidden=true">Cancelar</button>
                    <button type="submit" class="botao"><i class="fa fa-check"></i> Confirmar retorno</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function abrirModalRetorno(id) {
    var modal = document.getElementById('modal-registrar-retorno');
    var form = document.getElementById('form-retorno');
    form.action = '/rh-educacional/afastamentos/' + id;
    modal.hidden = false;
}
</script>
@endif
@endsection
