<?php

namespace iEducar\Packages\BuritiRhEducacional\Http\Controllers;

use iEducar\Packages\BuritiRhEducacional\Services\DocumentoRhService;
use iEducar\Packages\BuritiRhEducacional\Support\Acesso;
use iEducar\Packages\BuritiRhEducacional\Support\Processos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\Response;

final class DocumentoController extends Controller
{
    public function emitir(Request $request, int $servidorId, DocumentoRhService $svc): Response|RedirectResponse
    {
        Acesso::exigir(Processos::DOCUMENTOS);

        $tipo = (string) $request->input('tipo', 'vinculo');
        $formato = (string) $request->input('formato', 'pdf');
        $cargos = $svc->cargosAssinatura();
        $regras = [];
        foreach (array_keys($cargos) as $idx) {
            $regras['signer_'.$idx] = 'required|integer|min:1';
        }
        $dados = $request->validate($regras);
        $selecoes = [];
        foreach (array_keys($cargos) as $idx) {
            $selecoes[$idx] = $dados['signer_'.$idx] ?? null;
        }
        $assinaturas = $svc->assinaturasSelecionadas($selecoes);
        if (count($assinaturas) !== count($cargos)) {
            return redirect()->back()->withInput()->with('erro', 'Informe quem assina em cada posição antes de gerar o documento.');
        }

        return $svc->emitir($servidorId, $tipo, $formato, $assinaturas);
    }
}
