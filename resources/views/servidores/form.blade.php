@extends('rh::layout')

@section('titulo', $servidor ? 'Editar servidor' : 'Novo servidor')
@section('migalha', $servidor ? 'Editar servidor' : 'Novo servidor')
@section('titulo-tela', $servidor ? 'Editar servidor #'.$servidor['id'] : 'Novo servidor')
@section('icone-tela', 'fa-id-badge')
@section('lead', $servidor ? 'Atualizar dados funcionais' : 'Cadastrar novo servidor na rede')

@section('conteudo')
<div class="bloco">
    <h2><i class="fa {{ $servidor ? 'fa-edit' : 'fa-plus' }}"></i> {{ $servidor ? 'Atualizar dados' : 'Cadastrar servidor' }}</h2>
    
    @if(!$servidor)
    <div class="aviso-portal" style="margin-bottom:16px">
        <p><strong>Regras de cadastro</strong><br>
        Busque uma pessoa física já cadastrada no núcleo i-Educar ou crie uma nova. O servidor vincula à pessoa e requer lotação inicial em uma escola do seu escopo. Após salvar, você poderá adicionar afastamentos e anexos na ficha do servidor.</p>
    </div>
    @endif

    <form method="post" action="{{ $servidor ? url('/rh-educacional/servidores/'.$servidor['id']) : url('/rh-educacional/servidores') }}" class="form-grid">
        @csrf
        @if($servidor)
            @method('PUT')
        @endif

        @if(!$servidor)
        <div class="col-wide">
            <label><strong>Buscar pessoa existente</strong>
                <input type="search" id="busca-pessoa" placeholder="Nome, CPF ou código" autocomplete="off">
            </label>
            <div id="resultado-busca" style="margin-top:8px"></div>
            <input type="hidden" name="idpes" id="idpes">
        </div>
        
        <div class="col-wide" style="border-top:1px solid var(--linha);padding-top:12px;margin-top:8px">
            <p style="color:var(--suave);font-size:.9rem">Ou preencha os dados para criar nova pessoa:</p>
        </div>
        @endif

        <label class="col-wide">Nome completo {{ !$servidor ? '*' : '' }}
            <input type="text" name="nome" value="{{ $servidor['nome'] ?? '' }}" {{ !$servidor ? 'required' : '' }}>
        </label>

        <label>CPF
            <input type="text" name="cpf" value="{{ $servidor['cpf'] ?? '' }}" placeholder="Somente números">
        </label>

        <label>Data de nascimento
            <input type="date" name="data_nasc" value="{{ $servidor['data_nasc'] ?? '' }}">
        </label>

        <label>Sexo
            <select name="sexo">
                <option value="">—</option>
                <option value="F" {{ ($servidor['sexo'] ?? '') === 'F' ? 'selected' : '' }}>Feminino</option>
                <option value="M" {{ ($servidor['sexo'] ?? '') === 'M' ? 'selected' : '' }}>Masculino</option>
            </select>
        </label>

        <label>Carga horária (horas/semana) {{ !$servidor ? '*' : '' }}
            <input type="number" name="carga" min="1" max="60" value="{{ isset($servidor['carga_horaria']) ? (int) round((float) $servidor['carga_horaria']) : 40 }}" {{ !$servidor ? 'required' : '' }}>
        </label>

        @if(!$servidor)
        <div class="col-wide" style="border-top:1px solid var(--linha);padding-top:12px;margin-top:8px">
            <h3 style="margin:0 0 12px;font-size:1rem">Lotação inicial *</h3>
        </div>

        <label class="col-wide">Escola *
            <select name="escola_id" required>
                <option value="">— Selecione —</option>
                @foreach($escolas as $esc)
                    <option value="{{ $esc['cod'] }}">{{ $esc['nome'] }}</option>
                @endforeach
            </select>
        </label>

        <label>Matrícula funcional
            <input type="text" name="matricula">
        </label>

        <label>Cargo / função *
            <input type="text" name="cargo" required placeholder="Ex.: Professor">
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
            </select>
        </label>
        @endif

        <div class="acoes">
            <a href="{{ $servidor ? url('/rh-educacional/servidores/'.$servidor['id']) : url('/rh-educacional/servidores') }}" class="botao claro">Cancelar</a>
            <button type="submit" class="botao">
                <i class="fa fa-save"></i> {{ $servidor ? 'Atualizar' : 'Salvar' }}
            </button>
        </div>
    </form>
</div>

@if(!$servidor)
<style>
#resultado-busca { max-height: 200px; overflow-y: auto; }
.resultado-item { padding: 8px; border: 1px solid var(--linha); margin-bottom: 4px; border-radius: 6px; cursor: pointer; }
.resultado-item:hover { background: var(--clara); }
.resultado-selecionado { background: var(--ok-fundo); border-color: var(--ok); }
</style>

<script>
(function() {
    var busca = document.getElementById('busca-pessoa');
    var resultado = document.getElementById('resultado-busca');
    var idpes = document.getElementById('idpes');
    var nomeInput = document.querySelector('input[name="nome"]');
    var timer;

    if (!busca) return;

    busca.addEventListener('input', function() {
        clearTimeout(timer);
        var q = busca.value.trim();
        if (q.length < 2) {
            resultado.innerHTML = '';
            return;
        }

        timer = setTimeout(function() {
            fetch('/rh-educacional/servidores-pessoas?q=' + encodeURIComponent(q))
                .then(r => r.json())
                .then(data => {
                    if (!data.itens || data.itens.length === 0) {
                        resultado.innerHTML = '<p style="color:var(--suave);font-size:.9rem">Nenhuma pessoa encontrada. Preencha os dados abaixo para criar nova.</p>';
                        return;
                    }

                    resultado.innerHTML = data.itens.map(p => {
                        var info = '#' + p.id;
                        if (p.cpf) info += ' · CPF ' + p.cpf;
                        if (p.ja_servidor) info += ' · <span style="color:var(--warn)">já servidor</span>';
                        
                        return '<div class="resultado-item" data-id="' + p.id + '" data-nome="' + p.nome + '" ' + (p.ja_servidor ? 'style="opacity:0.5;cursor:not-allowed"' : '') + '>' +
                            '<strong>' + p.nome + '</strong><br>' +
                            '<small>' + info + '</small>' +
                            '</div>';
                    }).join('');
                });
        }, 300);
    });

    resultado.addEventListener('click', function(e) {
        var item = e.target.closest('.resultado-item');
        if (!item || item.style.opacity === '0.5') return;

        document.querySelectorAll('.resultado-item').forEach(el => el.classList.remove('resultado-selecionado'));
        item.classList.add('resultado-selecionado');

        idpes.value = item.dataset.id;
        nomeInput.value = item.dataset.nome;
        nomeInput.required = false;
    });
})();
</script>
@endif
@endsection
