<?php

namespace iEducar\Packages\BuritiRhEducacional\Http\Controllers;

use iEducar\Packages\BuritiRhEducacional\Services\AfastamentosService;
use iEducar\Packages\BuritiRhEducacional\Services\ServidoresService;
use iEducar\Packages\BuritiRhEducacional\Support\Acesso;
use iEducar\Packages\BuritiRhEducacional\Support\Processos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class AfastamentoController extends Controller
{
    public function index(AfastamentosService $svc, ServidoresService $servidoresSvc): View
    {
        Acesso::exigir(Processos::AFASTAMENTOS);

        return view('rh::afastamentos.index', [
            'afastamentos' => $svc->listar(),
            'servidores' => $servidoresSvc->listar(500),
            'motivos' => $svc->motivosOpcoes(),
            'podeGravar' => Acesso::permite(Processos::AFASTAMENTOS, 'gravar'),
        ]);
    }

    public function store(Request $request, AfastamentosService $svc): RedirectResponse
    {
        Acesso::exigir(Processos::AFASTAMENTOS, 'gravar');

        $r = $svc->criar([
            'servidor_id' => $request->filled('servidor_id') ? (int) $request->input('servidor_id') : 0,
            'motivo_id' => $request->filled('motivo_id') ? (int) $request->input('motivo_id') : 0,
            'data_saida' => $request->input('data_saida'),
            'data_retorno' => $request->input('data_retorno'),
        ]);

        return redirect('/rh-educacional/afastamentos')
            ->with($r['ok'] ? 'ok' : 'erro', $r['mensagem']);
    }

    public function update(Request $request, int $id, AfastamentosService $svc): RedirectResponse
    {
        Acesso::exigir(Processos::AFASTAMENTOS, 'gravar');

        $r = $svc->registrarRetorno($id, [
            'data_retorno' => $request->input('data_retorno'),
        ]);

        return redirect('/rh-educacional/afastamentos')
            ->with($r['ok'] ? 'ok' : 'erro', $r['mensagem']);
    }

    public function destroy(int $id, AfastamentosService $svc): RedirectResponse
    {
        Acesso::exigir(Processos::AFASTAMENTOS, 'gravar');

        $r = $svc->excluir($id);

        return redirect('/rh-educacional/afastamentos')
            ->with($r['ok'] ? 'ok' : 'erro', $r['mensagem']);
    }
}
