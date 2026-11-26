<?php

namespace iEducar\Packages\BuritiRhEducacional\Services;

/**
 * Carga demo PoC — não grava no núcleo; apenas materializa dados de demonstração
 * para telas do shell quando o core está vazio.
 */
final class RhDemoService
{
    /**
     * @return array{pulado:bool,mensagem:string,lotacoes:int,cessoes:int}
     */
    public function executar(bool $force = false): array
    {
        $lotacoes = app(LotacaoPoC::class);
        $cessoes = app(CessaoPoC::class);

        $listaLot = $lotacoes->listar();
        $doCore = $listaLot !== [] && ! str_contains((string) ($listaLot[0]['cargo'] ?? ''), 'Professor —')
            && ($listaLot[0]['servidor'] ?? '') !== 'Ana Paula Ferreira';

        if ($doCore && ! $force) {
            return [
                'pulado' => true,
                'mensagem' => 'Núcleo já tem lotações/servidores — demo não sobrescreve. Use --force só para inspecionar arrays demo.',
                'lotacoes' => count($listaLot),
                'cessoes' => count($cessoes->listar()),
            ];
        }

        $demoLot = $lotacoes->demo();
        $demoCes = $cessoes->listar();

        return [
            'pulado' => false,
            'mensagem' => sprintf(
                'Demo RH pronta: %d lotações + %d cessões (somente leitura no shell; núcleo intacto).',
                count($demoLot),
                count($demoCes),
            ),
            'lotacoes' => count($demoLot),
            'cessoes' => count($demoCes),
        ];
    }
}
