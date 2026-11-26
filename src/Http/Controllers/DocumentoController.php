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

        return $svc->emitir($servidorId, $tipo, $formato);
    }
}
