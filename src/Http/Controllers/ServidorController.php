<?php

namespace iEducar\Packages\BuritiRhEducacional\Http\Controllers;

use iEducar\Packages\BuritiRhEducacional\Services\AnexoRhService;
use iEducar\Packages\BuritiRhEducacional\Services\DocumentoRhService;
use iEducar\Packages\BuritiRhEducacional\Services\PerfisAcessoService;
use iEducar\Packages\BuritiRhEducacional\Services\ServidoresService;
use iEducar\Packages\BuritiRhEducacional\Support\Acesso;
use iEducar\Packages\BuritiRhEducacional\Support\Processos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class ServidorController extends Controller
{
    public function index(Request $request, ServidoresService $svc, PerfisAcessoService $perfis): View
    {
        Acesso::exigir(Processos::CADASTRO_CORE);

        $filtros = [
            'q' => (string) $request->query('q', ''),
            'perfil' => $request->filled('perfil') ? (int) $request->query('perfil') : null,
            'escola_id' => $request->filled('escola_id') ? (int) $request->query('escola_id') : null,
            'acesso' => (string) $request->query('acesso', ''),
            'situacao' => (string) $request->query('situacao', 'ativos'),
            'lotacao' => (string) $request->query('lotacao', ''),
            'papel_temp' => (string) $request->query('papel_temp', ''),
        ];

        $servidores = $svc->listar(200, null, $filtros);

        return view('rh::servidores.index', [
            'servidores' => $servidores,
            'escolas' => $svc->escolasOpcoes(),
            'tipos' => $perfis->tiposDisponiveis(),
            'filtros' => $filtros,
            'busca' => $filtros['q'],
            'podeGravar' => Acesso::permite(Processos::CADASTRO_CORE, 'gravar'),
            'temPapeisTemporarios' => class_exists(\iEducar\Packages\BuritiPapeisTemporarios\Models\AtribuicaoPapel::class),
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

    public function show(int $id, ServidoresService $svc, AnexoRhService $anexos, PerfisAcessoService $perfis, DocumentoRhService $documentos): View|RedirectResponse
    {
        Acesso::exigir(Processos::CADASTRO_CORE);

        $r = $svc->detalhar($id);

        if (! $r['ok']) {
            return redirect('/rh-educacional/servidores')->with('erro', $r['mensagem']);
        }

        return view('rh::servidores.show', [
            'servidor' => $r['servidor'],
            'anexos' => $anexos->listar($id),
            'perfil' => $perfis->resumoDoServidor($id),
            'podeGravar' => Acesso::permite(Processos::CADASTRO_CORE, 'gravar'),
            'documentosCargos' => $documentos->cargosAssinatura(),
            'documentosAssinantes' => $documentos->signatariosDisponiveis(),
            'documentosEmissao' => $documentos->documentosDoServidor($id),
        ]);
    }

    public function perfil(int $id, ServidoresService $svc, PerfisAcessoService $perfis): View|RedirectResponse
    {
        Acesso::exigir(Processos::CADASTRO_CORE);

        $r = $svc->detalhar($id);
        if (! $r['ok']) {
            return redirect('/rh-educacional/servidores')->with('erro', $r['mensagem']);
        }

        return view('rh::servidores.perfil', [
            'servidor' => $r['servidor'],
            'perfil' => $perfis->resumoDoServidor($id),
            'tipos' => $perfis->tiposDisponiveis(),
            'escolas' => $svc->escolasOpcoes(),
            'podeGravar' => Acesso::permite(Processos::CADASTRO_CORE, 'gravar'),
            'temPapeisTemporarios' => class_exists(\iEducar\Packages\BuritiPapeisTemporarios\Models\AtribuicaoPapel::class),
            'urlUsuarioNucleo' => url('/intranet/educar_usuario_cad.php?ref_pessoa='.$id),
            'urlUsuarioDetalhe' => url('/intranet/educar_usuario_det.php?ref_pessoa='.$id),
        ]);
    }

    public function alterarPerfilBase(Request $request, int $id, PerfisAcessoService $perfis, ServidoresService $svc): RedirectResponse
    {
        Acesso::exigir(Processos::CADASTRO_CORE, 'gravar');

        $r = $svc->detalhar($id);
        if (! $r['ok']) {
            return redirect('/rh-educacional/servidores')->with('erro', $r['mensagem']);
        }

        $dados = $request->validate([
            'ref_cod_tipo_usuario' => 'required|integer|min:1',
            'motivo' => 'nullable|string|max:500',
        ]);

        $res = $perfis->alterarPerfilBase(
            $id,
            (int) $dados['ref_cod_tipo_usuario'],
            $dados['motivo'] ?? null,
        );

        return redirect('/rh-educacional/servidores/'.$id.'/perfil')
            ->with($res['ok'] ? 'ok' : 'erro', $res['mensagem']);
    }

    public function concederPapelTemporario(Request $request, int $id, PerfisAcessoService $perfis, ServidoresService $svc): RedirectResponse
    {
        Acesso::exigir(Processos::CADASTRO_CORE, 'gravar');

        $r = $svc->detalhar($id);
        if (! $r['ok']) {
            return redirect('/rh-educacional/servidores')->with('erro', $r['mensagem']);
        }

        $dados = $request->validate([
            'ref_cod_tipo_usuario' => 'required|integer|min:1',
            'inicio_em' => 'required|date',
            'fim_em' => 'required|date',
            'motivo' => 'nullable|string|max:500',
            'ref_cod_escola' => 'nullable|integer|min:1',
        ]);

        $res = $perfis->concederPapelTemporario(
            $id,
            (int) $dados['ref_cod_tipo_usuario'],
            (string) $dados['inicio_em'],
            (string) $dados['fim_em'],
            $dados['motivo'] ?? null,
            isset($dados['ref_cod_escola']) ? (int) $dados['ref_cod_escola'] : null,
        );

        return redirect('/rh-educacional/servidores/'.$id.'/perfil')
            ->with($res['ok'] ? 'ok' : 'erro', $res['mensagem']);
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
