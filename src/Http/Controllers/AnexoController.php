<?php

namespace iEducar\Packages\BuritiRhEducacional\Http\Controllers;

use iEducar\Packages\BuritiRhEducacional\Services\AnexoRhService;
use iEducar\Packages\BuritiRhEducacional\Support\Acesso;
use iEducar\Packages\BuritiRhEducacional\Support\Processos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class AnexoController extends Controller
{
    public function store(Request $request, int $servidorId, AnexoRhService $svc): RedirectResponse
    {
        Acesso::exigir(Processos::CADASTRO_CORE, 'gravar');

        if (! $request->hasFile('arquivo')) {
            return back()->with('erro', 'Nenhum arquivo enviado.');
        }

        $arquivo = $request->file('arquivo');
        $tipo = (string) $request->input('tipo', 'documento');
        $titulo = (string) $request->input('titulo', $arquivo->getClientOriginalName());

        $r = $svc->salvar($servidorId, $arquivo, $tipo, $titulo);

        return back()->with($r['ok'] ? 'ok' : 'erro', $r['mensagem']);
    }

    public function destroy(int $servidorId, int $id, AnexoRhService $svc): RedirectResponse
    {
        Acesso::exigir(Processos::CADASTRO_CORE, 'gravar');

        $r = $svc->excluir($id, $servidorId);

        return back()->with($r['ok'] ? 'ok' : 'erro', $r['mensagem']);
    }

    public function download(int $servidorId, int $id, AnexoRhService $svc): BinaryFileResponse|RedirectResponse
    {
        Acesso::exigir(Processos::CADASTRO_CORE);

        $r = $svc->obter($id, $servidorId);

        if (! $r['ok']) {
            return back()->with('erro', $r['mensagem']);
        }

        return response()->download($r['path'], $r['nome'], ['Content-Type' => $r['mime']]);
    }
}
