<?php

namespace iEducar\Packages\BuritiRhEducacional\Http\Controllers;

use iEducar\Packages\BuritiRhEducacional\Services\LotacoesService;
use iEducar\Packages\BuritiRhEducacional\Services\ServidoresService;
use iEducar\Packages\BuritiRhEducacional\Support\Acesso;
use iEducar\Packages\BuritiRhEducacional\Support\Processos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class LotacaoController extends Controller
{
    public function index(LotacoesService $svc, ServidoresService $servidoresSvc): View
    {
        Acesso::exigir(Processos::LOTACOES);

        return view('rh::lotacoes.index', [
            'lotacoes' => $svc->listar(),
            'servidores' => $servidoresSvc->listar(500),
            'escolas' => $servidoresSvc->escolasOpcoes(),
            'podeGravar' => Acesso::permite(Processos::LOTACOES, 'gravar'),
        ]);
    }

    public function docentes(LotacoesService $svc): View
    {
        Acesso::exigir(Processos::LOTACOES);

        $ano = (int) date('Y');
        $docentes = $svc->listarDocentesEmTurma($ano);

        return view('rh::lotacoes.docentes', [
            'ano' => $ano,
            'docentes' => $docentes,
        ]);
    }

    public function store(Request $request, LotacoesService $svc): RedirectResponse
    {
        Acesso::exigir(Processos::LOTACOES, 'gravar');

        $r = $svc->criar([
            'servidor_id' => $request->filled('servidor_id') ? (int) $request->input('servidor_id') : 0,
            'escola_id' => $request->filled('escola_id') ? (int) $request->input('escola_id') : 0,
            'cargo' => $request->input('cargo'),
            'matricula' => $request->input('matricula'),
            'data_admissao' => $request->input('data_admissao'),
            'carga_horaria' => $request->filled('carga_horaria') ? (float) $request->input('carga_horaria') : null,
            'ano' => $request->filled('ano') ? (int) $request->input('ano') : null,
            'periodo' => $request->input('periodo'),
            'hora_inicial' => $request->input('hora_inicial'),
            'hora_final' => $request->input('hora_final'),
        ]);

        return redirect('/rh-educacional/lotacoes')
            ->with($r['ok'] ? 'ok' : 'erro', $r['mensagem']);
    }

    public function update(Request $request, int $id, LotacoesService $svc): RedirectResponse
    {
        Acesso::exigir(Processos::LOTACOES, 'gravar');

        $r = $svc->atualizar($id, [
            'cargo' => $request->input('cargo'),
            'matricula' => $request->input('matricula'),
            'carga_horaria' => $request->filled('carga_horaria') ? (float) $request->input('carga_horaria') : null,
            'periodo' => $request->input('periodo'),
            'hora_inicial' => $request->input('hora_inicial'),
            'hora_final' => $request->input('hora_final'),
        ]);

        return redirect('/rh-educacional/lotacoes')
            ->with($r['ok'] ? 'ok' : 'erro', $r['mensagem']);
    }

    public function encerrar(int $id, LotacoesService $svc): RedirectResponse
    {
        Acesso::exigir(Processos::LOTACOES, 'gravar');

        $r = $svc->encerrar($id);

        return redirect('/rh-educacional/lotacoes')
            ->with($r['ok'] ? 'ok' : 'erro', $r['mensagem']);
    }
}
