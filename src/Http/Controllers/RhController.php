<?php

namespace iEducar\Packages\BuritiRhEducacional\Http\Controllers;

use iEducar\Packages\BuritiRhEducacional\Services\CessaoPoC;
use iEducar\Packages\BuritiRhEducacional\Services\IntegracaoEducacional;
use iEducar\Packages\BuritiRhEducacional\Services\LotacaoPoC;
use iEducar\Packages\BuritiRhEducacional\Services\PainelRh;
use iEducar\Packages\BuritiRhEducacional\Services\ServidoresService;
use iEducar\Packages\BuritiRhEducacional\Support\Acesso;
use iEducar\Packages\BuritiRhEducacional\Support\Processos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class RhController extends Controller
{
    public function painel(PainelRh $painel): View
    {
        Acesso::exigir(Processos::PAINEL);

        return view('rh::painel', [
            'contagens' => $painel->contagens(),
            'atalhos' => $painel->atalhos(),
            'podeGravar' => Acesso::permite(Processos::CADASTRO_CORE, 'gravar'),
        ]);
    }

    public function servidores(Request $request, ServidoresService $svc): View|JsonResponse
    {
        Acesso::exigir(Processos::CADASTRO_CORE);

        $busca = (string) $request->query('q', '');
        $servidores = $svc->listar(80, $busca);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'itens' => $servidores,
                'busca' => $busca,
            ]);
        }

        return view('rh::servidores', [
            'servidores' => $servidores,
            'escolas' => $svc->escolasOpcoes(),
            'busca' => $busca,
            'podeGravar' => Acesso::permite(Processos::CADASTRO_CORE, 'gravar'),
            'podeUnificar' => Acesso::permiteMenu()['unificacao'] ?? false,
            'urlCadastroPessoa' => url('/intranet/atendidos_cad.php'),
            'urlUnificacao' => url('/intranet/educar_unifica_pessoa.php'),
            'urlHistoricoUnificacao' => url('/unificacao-pessoa'),
        ]);
    }

    public function salvarServidor(Request $request, ServidoresService $svc): RedirectResponse
    {
        Acesso::exigir(Processos::CADASTRO_CORE, 'gravar');

        $r = $svc->cadastrarCompleto([
            'idpes' => $request->filled('idpes') ? (int) $request->input('idpes') : null,
            'nome' => (string) $request->input('nome', ''),
            'cpf' => $request->input('cpf'),
            'data_nasc' => $request->input('data_nasc'),
            'sexo' => $request->input('sexo'),
            'carga' => $request->filled('carga') ? (float) $request->input('carga') : null,
            'escola_id' => $request->filled('escola_id') ? (int) $request->input('escola_id') : null,
            'matricula' => $request->input('matricula'),
            'data_admissao' => $request->input('data_admissao'),
            'tipo_contrato' => $request->input('tipo_contrato'),
            'cargo' => $request->input('cargo'),
            'area' => $request->input('area'),
            'turno' => $request->input('turno'),
            'centro_custo' => $request->input('centro_custo'),
            'tipo_atividade' => $request->input('tipo_atividade'),
            'fonte_recurso' => $request->input('fonte_recurso'),
            'observacao' => $request->input('observacao'),
        ]);

        return redirect('/rh-educacional/servidores')
            ->with($r['ok'] ? 'ok' : 'erro', $r['mensagem']);
    }

    public function buscarPessoas(Request $request, ServidoresService $svc): Response
    {
        Acesso::exigir(Processos::CADASTRO_CORE);
        $termo = (string) $request->query('q', '');
        $itens = $svc->buscarPessoas($termo, 20);

        return response()->json(['ok' => true, 'itens' => $itens]);
    }

    public function lotacoes(LotacaoPoC $poc): View
    {
        Acesso::exigir(Processos::LOTACOES);

        return view('rh::lotacoes', [
            'lotacoes' => $poc->listar(),
            'podeGravar' => Acesso::permite(Processos::LOTACOES, 'gravar'),
        ]);
    }

    public function cessoes(CessaoPoC $poc): View
    {
        Acesso::exigir(Processos::CESSOES);

        return view('rh::cessoes', [
            'cessoes' => $poc->listar(),
        ]);
    }

    public function integracoes(IntegracaoEducacional $mapa): View
    {
        Acesso::exigir(Processos::INTEGRACOES);
        if (! Acesso::isAdmin() && ! Acesso::isInstitucional()) {
            abort(403, 'Turmas e ecossistema restrito a administradores.');
        }

        return view('rh::integracoes', [
            'mapa' => $mapa->mapa(),
        ]);
    }

    public function auditoria(): View
    {
        Acesso::exigir(Processos::AUDITORIA);
        if (! Acesso::isAdmin()) {
            abort(403, 'Auditoria restrita a administradores.');
        }

        return view('rh::auditoria', [
            'itens' => [
                ['quando' => now()->subHours(2)->format('d/m/Y H:i'), 'acao' => 'Acesso ao painel RH', 'autor' => 'sistema'],
                ['quando' => now()->subHours(5)->format('d/m/Y H:i'), 'acao' => 'Consulta de lotações', 'autor' => 'sistema'],
                ['quando' => now()->subDay()->format('d/m/Y H:i'), 'acao' => 'Menu Servidores → shell RH', 'autor' => 'migração'],
            ],
        ]);
    }

    public function exportarServidores(Request $request, ServidoresService $svc): Response|RedirectResponse
    {
        Acesso::exigir(Processos::CADASTRO_CORE);

        $formato = strtolower(trim((string) $request->input('formato', 'csv'))) ?: 'csv';
        // PDF síncrono com Dompdf trava em listas grandes — limite curto e sem QR por padrão.
        $limite = $formato === 'pdf'
            ? ServidoresService::LIMITE_EXPORT_PDF
            : ServidoresService::LIMITE_EXPORT_TABELA;

        @set_time_limit($formato === 'pdf' ? 45 : 120);
        if (function_exists('ini_set')) {
            @ini_set('memory_limit', $formato === 'pdf' ? '256M' : '512M');
        }

        $lista = $svc->listar($limite, $request->input('q'));
        $linhas = array_map(static fn (array $s): array => [
            $s['id'],
            $s['nome'],
            $s['matricula'] ?? '—',
            $s['cargo'] ?? '—',
            $s['escola'] ?? '—',
            $s['carga'] ?? '—',
        ], $lista);

        if (! $request->has('validacao') && $formato === 'pdf') {
            $request->merge(['validacao' => '0']);
        }

        $subtitulo = 'Cadastro funcional';
        if ($formato === 'pdf' && count($lista) >= ServidoresService::LIMITE_EXPORT_PDF) {
            $subtitulo .= ' · PDF limitado a '.ServidoresService::LIMITE_EXPORT_PDF.' registros (use CSV/XLSX para a lista completa)';
        }

        return \iEducar\Packages\BuritiExportacaoUnificada\Support\ExportacaoModulo::download(
            'Servidores da rede',
            ['ID', 'Nome', 'Matrícula', 'Cargo', 'Escola', 'Carga'],
            $linhas,
            'RH educacional',
            $formato,
            $subtitulo,
            null,
            'rh-servidores',
        );
    }

    public function exportarLotacoes(Request $request, LotacaoPoC $poc): Response|RedirectResponse
    {
        Acesso::exigir(Processos::LOTACOES);
        $linhas = array_map(static fn (array $l): array => [
            $l['servidor'], $l['escola'], $l['cargo'], $l['inicio'], $l['fim'] ?? '—', $l['status'],
        ], $poc->listar(500));

        return \iEducar\Packages\BuritiExportacaoUnificada\Support\ExportacaoModulo::download(
            'Lotações',
            ['Servidor', 'Escola', 'Cargo', 'Início', 'Fim', 'Status'],
            $linhas,
            'RH educacional',
            (string) $request->input('formato', 'pdf'),
            'Vínculo servidor × escola',
            null,
            'rh-lotacoes',
        );
    }
}
