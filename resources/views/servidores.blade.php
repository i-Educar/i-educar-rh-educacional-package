@extends('rh::layout')

@section('titulo', 'Servidores')
@section('migalha', 'Servidores')
@section('titulo-tela', 'Servidores')
@section('icone-tela', 'fa-id-badge')
@section('lead', 'Cadastro no módulo RH — busca pessoa existente ou cria no núcleo (pessoa/servidor/lotação), com campos do edital.')

@section('acoes-topo')
    @include('exportacao::partials.botoes-exportar', [
        'action' => url('/rh-educacional/servidores/exportar'),
        'formatos' => ['csv', 'xlsx', 'pdf'],
        'formatoPadrao' => 'csv',
        'opcoes' => [
            ['value' => 'lista', 'label' => 'Lista de servidores (CSV/XLSX recomendados; PDF até 100)'],
        ],
        'campoExtra' => ['q' => $busca ?? ''],
        'tituloModal' => 'Download — Servidores',
        'leadModal' => 'Prefira CSV ou XLSX para listas grandes. PDF usa Dompdf e fica limitado a 100 registros para não travar o sistema.',
    ])
    @if(!empty($podeUnificar))
        <a class="botao claro icone" href="{{ $urlUnificacao ?? url('/intranet/educar_unifica_pessoa.php') }}" title="Unificar pessoas" aria-label="Unificar pessoas"><i aria-hidden="true" class="fa fa-compress"></i></a>
        <a class="botao claro icone" href="{{ $urlHistoricoUnificacao ?? url('/unificacao-pessoa') }}" title="Histórico de unificações"><i aria-hidden="true" class="fa fa-history"></i></a>
    @endif
    @if($podeGravar)
        <button type="button" class="botao icone" data-buriti-modal="modal-novo-servidor" title="Novo servidor" aria-label="Novo servidor"><i aria-hidden="true" class="fa fa-plus"></i></button>
    @endif
    <form method="get" action="{{ url('/rh-educacional/servidores') }}" id="form-busca-servidores" class="form-busca-dinamica" style="display:flex;gap:8px;align-items:center" role="search">
        <input type="search" id="busca-servidores-q" name="q" value="{{ $busca }}" placeholder="Buscar nome…" autocomplete="off" aria-label="Buscar servidores por nome" style="min-height:36px;padding:6px 10px;border:1px solid var(--linha);border-radius:8px;min-width:min(240px,42vw)">
        <span id="busca-servidores-status" class="busca-status" aria-live="polite" hidden style="font-size:.78rem;color:var(--suave)"></span>
    </form>
@endsection

@section('conteudo')
<section class="bloco">
    <h2><i class="fa fa-list"></i> Cadastro</h2>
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
                </tr>
            </thead>
            <tbody id="lista-servidores-corpo">
                @forelse($servidores as $s)
                    <tr>
                        <td>{{ $s['id'] }}</td>
                        <td>{{ $s['nome'] }}</td>
                        <td>{{ $s['matricula'] ?? '—' }}</td>
                        <td>{{ $s['cargo'] ?? '—' }}</td>
                        <td>{{ $s['escola'] ?? '—' }}</td>
                        <td>{{ $s['carga'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr data-vazio="1"><td colspan="6">Nenhum servidor no escopo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

@if($podeGravar)
<div class="buriti-modal-backdrop" id="modal-novo-servidor" hidden role="dialog" aria-modal="true" aria-labelledby="modal-novo-servidor-titulo">
    <div class="buriti-modal buriti-modal-largo">
        <header>
            <div>
                <h2 id="modal-novo-servidor-titulo"><i class="fa fa-id-badge"></i> Novo servidor</h2>
                <p>Busque uma pessoa já cadastrada ou abra o cadastro completo do i-Educar; depois informe lotação e dados do edital (TR 5.1).</p>
            </div>
            <button type="button" class="buriti-modal-fechar" data-buriti-fechar aria-label="Fechar">
                <i class="fa fa-times"></i>
            </button>
        </header>
        <div class="buriti-modal-corpo">
            <form method="post" action="{{ url('/rh-educacional/servidores') }}" class="form-grid" id="form-novo-servidor">
                @csrf
                <input type="hidden" name="idpes" id="srv-idpes" value="">

                <div class="col-wide srv-modo">
                    <button type="button" class="botao claro ativo" data-srv-modo="buscar">1. Buscar pessoa</button>
                    <button type="button" class="botao claro" data-srv-modo="criar">Criar rápida no RH</button>
                    <a class="botao claro" href="{{ $urlCadastroPessoa ?? url('/intranet/atendidos_cad.php') }}" target="_blank" rel="noopener">
                        <i class="fa fa-external-link"></i> Cadastro completo i-Educar
                    </a>
                </div>

                <div class="col-wide" data-srv-painel="buscar">
                    <label>Buscar por nome, CPF ou código
                        <div class="srv-busca-linha">
                            <input type="search" id="srv-busca-q" placeholder="Ex.: Maria Silva ou 000.000.000-00" autocomplete="off">
                            <button type="button" class="botao claro" id="srv-busca-btn"><i class="fa fa-search"></i></button>
                        </div>
                    </label>
                    <div id="srv-busca-resultados" class="srv-busca-resultados" hidden></div>
                    <p class="srv-pessoa-selecionada" id="srv-pessoa-selecionada" hidden></p>
                </div>

                <div class="col-wide" data-srv-painel="criar" hidden>
                    <div class="form-grid">
                        <label class="col-wide">Nome completo *
                            <input type="text" name="nome" id="srv-nome" maxlength="150">
                        </label>
                        <label>CPF
                            <input type="text" name="cpf" id="srv-cpf" maxlength="14" inputmode="numeric" placeholder="somente números">
                        </label>
                        <label>Data de nascimento
                            <input type="date" name="data_nasc" id="srv-data-nasc">
                        </label>
                        <label>Sexo
                            <select name="sexo" id="srv-sexo">
                                <option value="">—</option>
                                <option value="F">Feminino</option>
                                <option value="M">Masculino</option>
                            </select>
                        </label>
                    </div>
                </div>

                <h3 class="col-wide srv-secao">Vínculo e lotação (obrigatórios do edital)</h3>
                <label>Matrícula funcional
                    <input type="text" name="matricula" maxlength="40">
                </label>
                <label>Data de admissão
                    <input type="date" name="data_admissao" value="{{ date('Y-m-d') }}">
                </label>
                <label>Tipo de contrato
                    <select name="tipo_contrato">
                        <option value="">—</option>
                        <option value="efetivo">Efetivo</option>
                        <option value="temporario">Temporário / ACT</option>
                        <option value="comissionado">Comissionado</option>
                        <option value="cedido">Cedido</option>
                    </select>
                </label>
                <label>Cargo / função *
                    <input type="text" name="cargo" required maxlength="80" placeholder="Ex.: Professor">
                </label>
                <label>Área de atuação
                    <input type="text" name="area" maxlength="80" placeholder="Obrigatório para docentes">
                </label>
                <label>Carga horária *
                    <input type="number" name="carga" min="1" max="60" step="1" value="40" required>
                </label>
                <label>Escola (lotação inicial) *
                    <select name="escola_id" required>
                        <option value="">— selecione —</option>
                        @foreach($escolas as $e)
                            <option value="{{ $e['cod'] }}">{{ $e['nome'] }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Turno
                    <select name="turno">
                        <option value="">—</option>
                        <option value="matutino">Matutino</option>
                        <option value="vespertino">Vespertino</option>
                        <option value="noturno">Noturno</option>
                        <option value="integral">Integral</option>
                    </select>
                </label>
                <label>Tipo de atividade
                    <select name="tipo_atividade">
                        <option value="regular">Regular</option>
                        <option value="readaptado">Readaptado</option>
                        <option value="reabilitado">Reabilitado</option>
                    </select>
                </label>
                <label>Centro de custo
                    <input type="text" name="centro_custo" maxlength="60">
                </label>
                <label>Fonte de recurso
                    <input type="text" name="fonte_recurso" maxlength="60">
                </label>
                <label class="col-wide">Observação
                    <textarea name="observacao" rows="2" maxlength="500"></textarea>
                </label>

                <div class="acoes">
                    <button type="button" class="botao claro" data-buriti-fechar>Cancelar</button>
                    <button class="botao" type="submit"><i class="fa fa-save"></i> Salvar no núcleo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    .buriti-modal-largo { width: min(760px, 96vw); }
    .srv-modo { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 4px; }
    .srv-modo .botao.ativo { background: var(--cor-tela); color: #fff; border-color: var(--cor-tela); }
    .srv-secao { margin: 8px 0 0; font-size: .85rem; color: var(--suave); letter-spacing: .04em; text-transform: uppercase; }
    .srv-busca-linha { display: flex; gap: 8px; }
    .srv-busca-linha input { flex: 1; min-height: 36px; padding: 6px 8px; border: 1px solid var(--linha); border-radius: 8px; font: inherit; }
    .srv-busca-resultados { margin-top: 8px; border: 1px solid var(--linha); border-radius: 10px; max-height: 180px; overflow: auto; background: #fff; }
    .srv-busca-resultados button { display: flex; width: 100%; text-align: left; gap: 8px; align-items: center; border: 0; border-bottom: 1px solid var(--linha); background: transparent; padding: 8px 10px; cursor: pointer; font: inherit; }
    .srv-busca-resultados button:hover { background: var(--clara); }
    .srv-busca-resultados small { color: var(--suave); }
    .srv-pessoa-selecionada { margin: 8px 0 0; padding: 8px 10px; border-radius: 8px; background: var(--ok-fundo); color: var(--ok); font-weight: 600; }
    .srv-busca-vazio { padding: 12px; display: grid; gap: 10px; }
    .srv-busca-vazio p { margin: 0; color: var(--suave); line-height: 1.4; }
    .srv-busca-vazio-acoes { display: flex; flex-wrap: wrap; gap: 8px; }
    .srv-busca-vazio-dica { font-size: .78rem; }
    .form-grid .col-wide { grid-column: 1 / -1; }
    .form-grid textarea { min-height: 64px; padding: 8px; border: 1px solid var(--linha); border-radius: 8px; font: inherit; resize: vertical; }
</style>
<script>
(function () {
    var form = document.getElementById('form-novo-servidor');
    if (!form) return;
    var idpes = document.getElementById('srv-idpes');
    var nome = document.getElementById('srv-nome');
    var selecionada = document.getElementById('srv-pessoa-selecionada');
    var resultados = document.getElementById('srv-busca-resultados');
    var painelBuscar = form.querySelector('[data-srv-painel="buscar"]');
    var painelCriar = form.querySelector('[data-srv-painel="criar"]');
    var botoesModo = form.querySelectorAll('[data-srv-modo]');
    var urlBusca = @json(url('/rh-educacional/servidores/pessoas'));
    var urlCadastroPessoa = @json($urlCadastroPessoa ?? url('/intranet/atendidos_cad.php'));

    function modo(m) {
        botoesModo.forEach(function (b) {
            b.classList.toggle('ativo', b.getAttribute('data-srv-modo') === m);
        });
        if (painelBuscar) painelBuscar.hidden = m !== 'buscar';
        if (painelCriar) painelCriar.hidden = m !== 'criar';
        if (m === 'criar') {
            idpes.value = '';
            if (selecionada) { selecionada.hidden = true; selecionada.textContent = ''; }
            if (nome) nome.required = true;
        } else if (nome) {
            nome.required = false;
        }
    }

    botoesModo.forEach(function (b) {
        b.addEventListener('click', function () { modo(b.getAttribute('data-srv-modo')); });
    });

    function buscar() {
        var q = (document.getElementById('srv-busca-q') || {}).value || '';
        if (q.trim().length < 2) {
            resultados.hidden = true;
            resultados.innerHTML = '';
            return;
        }
        resultados.hidden = false;
        resultados.innerHTML = '<p style="padding:8px 10px;margin:0;color:var(--suave)">Buscando…</p>';
        fetch(urlBusca + '?q=' + encodeURIComponent(q.trim()), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        }).then(function (r) { return r.json(); }).then(function (data) {
            var itens = (data && data.itens) || [];
            if (!itens.length) {
                resultados.innerHTML =
                    '<div class="srv-busca-vazio">'
                    + '<p><strong>Nenhuma pessoa encontrada</strong> para «' + String(q.trim()).replace(/</g, '&lt;') + '».</p>'
                    + '<div class="srv-busca-vazio-acoes">'
                    + '<button type="button" class="botao claro" data-srv-ir-criar><i class="fa fa-plus"></i> Criar rápida no RH</button>'
                    + '<a class="botao" href="' + urlCadastroPessoa + '" target="_blank" rel="noopener"><i class="fa fa-user-plus"></i> Cadastrar no i-Educar</a>'
                    + '</div>'
                    + '<p class="srv-busca-vazio-dica">O cadastro completo abre a tela clássica de pessoa física. Depois volte e busque pelo nome ou CPF.</p>'
                    + '</div>';
                return;
            }
            resultados.innerHTML = itens.map(function (p) {
                var meta = [];
                if (p.cpf) meta.push('CPF ' + p.cpf);
                meta.push('#' + p.id);
                if (p.ja_servidor) meta.push('já servidor');
                return '<button type="button" data-id="' + p.id + '" data-nome="' + String(p.nome).replace(/"/g, '&quot;') + '" ' + (p.ja_servidor ? 'disabled' : '') + '>'
                    + '<strong>' + p.nome + '</strong><small>' + meta.join(' · ') + '</small></button>';
            }).join('');
        }).catch(function () {
            resultados.innerHTML = '<p style="padding:8px 10px;margin:0;color:var(--erro)">Falha na busca.</p>';
        });
    }

    var btnBusca = document.getElementById('srv-busca-btn');
    var inputBusca = document.getElementById('srv-busca-q');
    var timerPessoa = null;
    if (btnBusca) btnBusca.addEventListener('click', buscar);
    if (inputBusca) {
        inputBusca.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); clearTimeout(timerPessoa); buscar(); }
        });
        inputBusca.addEventListener('input', function () {
            clearTimeout(timerPessoa);
            timerPessoa = setTimeout(buscar, 280);
        });
        inputBusca.addEventListener('search', function () {
            clearTimeout(timerPessoa);
            buscar();
        });
    }
    resultados.addEventListener('click', function (e) {
        var irCriar = e.target.closest('[data-srv-ir-criar]');
        if (irCriar) {
            var qAtual = (document.getElementById('srv-busca-q') || {}).value || '';
            modo('criar');
            if (nome && !nome.value.trim()) nome.value = qAtual.trim();
            return;
        }
        var btn = e.target.closest('button[data-id]');
        if (!btn || btn.disabled) return;
        idpes.value = btn.getAttribute('data-id');
        if (nome) nome.value = btn.getAttribute('data-nome') || '';
        selecionada.hidden = false;
        selecionada.textContent = 'Selecionada: ' + btn.getAttribute('data-nome') + ' (#' + btn.getAttribute('data-id') + ')';
        resultados.hidden = true;
    });

    form.addEventListener('submit', function (e) {
        var criar = painelCriar && !painelCriar.hidden;
        if (!criar && !idpes.value) {
            e.preventDefault();
            alert('Selecione uma pessoa na busca ou alterne para criar nova.');
            return;
        }
        if (criar && nome && !nome.value.trim()) {
            e.preventDefault();
            alert('Informe o nome completo.');
        }
    });

    modo('buscar');
})();
</script>
@endif

<script>
(function () {
    var form = document.getElementById('form-busca-servidores');
    var input = document.getElementById('busca-servidores-q');
    var corpo = document.getElementById('lista-servidores-corpo');
    var status = document.getElementById('busca-servidores-status');
    if (!form || !input || !corpo) return;

    var timer = null;
    var reqId = 0;
    var urlBase = form.getAttribute('action') || window.location.pathname;

    function escapar(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function textoCelula(v) {
        return v == null || v === '' ? '—' : String(v);
    }

    function pintar(itens) {
        if (!itens || !itens.length) {
            corpo.innerHTML = '<tr data-vazio="1"><td colspan="6">Nenhum servidor encontrado.</td></tr>';
            return;
        }
        corpo.innerHTML = itens.map(function (s) {
            return '<tr>'
                + '<td>' + escapar(s.id) + '</td>'
                + '<td>' + escapar(s.nome) + '</td>'
                + '<td>' + escapar(textoCelula(s.matricula)) + '</td>'
                + '<td>' + escapar(textoCelula(s.cargo)) + '</td>'
                + '<td>' + escapar(textoCelula(s.escola)) + '</td>'
                + '<td>' + escapar(textoCelula(s.carga)) + '</td>'
                + '</tr>';
        }).join('');
    }

    function sincronizarExportacao(q) {
        document.querySelectorAll('form[action*="servidores/exportar"] input[name="q"]').forEach(function (el) {
            el.value = q;
        });
    }

    function atualizarUrl(q) {
        var url = new URL(urlBase, window.location.origin);
        if (q) url.searchParams.set('q', q);
        else url.searchParams.delete('q');
        if (window.history && window.history.replaceState) {
            window.history.replaceState({}, '', url.pathname + url.search);
        }
    }

    function buscar(imediato) {
        var q = (input.value || '').trim();
        clearTimeout(timer);
        var rodar = function () {
            var id = ++reqId;
            if (status) {
                status.hidden = false;
                status.textContent = q ? 'Buscando…' : 'Atualizando…';
            }
            var url = new URL(urlBase, window.location.origin);
            if (q) url.searchParams.set('q', q);
            fetch(url.toString(), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            }).then(function (r) {
                if (!r.ok) throw new Error('falha');
                return r.json();
            }).then(function (data) {
                if (id !== reqId) return;
                pintar(data.itens || []);
                sincronizarExportacao(q);
                atualizarUrl(q);
                if (status) {
                    var n = (data.itens || []).length;
                    status.textContent = q
                        ? (n + (n === 1 ? ' resultado' : ' resultados'))
                        : '';
                    status.hidden = !q;
                }
            }).catch(function () {
                if (id !== reqId) return;
                if (status) {
                    status.hidden = false;
                    status.textContent = 'Não foi possível buscar.';
                }
            });
        };
        if (imediato) rodar();
        else timer = setTimeout(rodar, 280);
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        buscar(true);
    });
    input.addEventListener('input', function () { buscar(false); });
    input.addEventListener('search', function () { buscar(true); });
})();
</script>
@endsection
