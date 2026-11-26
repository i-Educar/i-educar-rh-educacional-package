<?php

namespace iEducar\Packages\BuritiRhEducacional\Http\Controllers;

use iEducar\Packages\BuritiRhEducacional\Services\AnexoRhService;
use iEducar\Packages\BuritiRhEducacional\Services\ServidoresService;
use iEducar\Packages\BuritiRhEducacional\Support\Acesso;
use iEducar\Packages\BuritiRhEducacional\Support\Processos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class ServidorController extends Controller
{
    public function index(Request $request, ServidoresService $svc): View
    {
        Acesso::exigir(Processos::CADASTRO_CORE);

        $busca = (string) $request->query('q', '');
        $servidores = $svc->listar(80, $busca);

        return view('rh::servidores.index', [
            'servidores' => $servidores,
            'escolas' => $svc->escolasOpcoes(),
            'busca' => $busca,
            'podeGravar' => Acesso::permite(Processos::CADASTRO_CORE, 'gravar'),
        ]);
    }

    public function create(ServidoresService $svc): View
    {
        Acesso::exigir(Processos::CADASTRO_CORE, 'gravar');

        return view('rh::servidores.form', [
            'servidor' => null,
            'escolas' => $svc->escolasOpcoes(),
            'acao' => 'criar',
        ]);
    }

    public function store(Request $request, ServidoresService $svc): RedirectResponse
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

    public function show(int $id, ServidoresService $svc, AnexoRhService $anexos): View|RedirectResponse
    {
        Acesso::exigir(Processos::CADASTRO_CORE);

        $r = $svc->detalhar($id);

        if (! $r['ok']) {
            return redirect('/rh-educacional/servidores')->with('erro', $r['mensagem']);
        }

        return view('rh::servidores.show', [
            'servidor' => $r['servidor'],
            'anexos' => $anexos->listar($id),
            'podeGravar' => Acesso::permite(Processos::CADASTRO_CORE, 'gravar'),
        ]);
    }

    public function edit(int $id, ServidoresService $svc): View|RedirectResponse
    {
        Acesso::exigir(Processos::CADASTRO_CORE, 'gravar');

        $r = $svc->detalhar($id);

        if (! $r['ok']) {
            return redirect('/rh-educacional/servidores')->with('erro', $r['mensagem']);
        }

        return view('rh::servidores.form', [
            'servidor' => $r['servidor'],
            'escolas' => $svc->escolasOpcoes(),
            'acao' => 'editar',
        ]);
    }

    public function update(Request $request, int $id, ServidoresService $svc): RedirectResponse
    {
        Acesso::exigir(Processos::CADASTRO_CORE, 'gravar');

        $r = $svc->atualizar($id, [
            'nome' => $request->input('nome'),
            'cpf' => $request->input('cpf'),
            'sexo' => $request->input('sexo'),
            'data_nasc' => $request->input('data_nasc'),
            'carga' => $request->filled('carga') ? (float) $request->input('carga') : null,
        ]);

        return redirect('/rh-educacional/servidores/'.$id)
            ->with($r['ok'] ? 'ok' : 'erro', $r['mensagem']);
    }

    public function destroy(int $id, ServidoresService $svc): RedirectResponse
    {
        Acesso::exigir(Processos::CADASTRO_CORE, 'gravar');

        $r = $svc->desativar($id);

        return redirect('/rh-educacional/servidores')
            ->with($r['ok'] ? 'ok' : 'erro', $r['mensagem']);
    }
}
