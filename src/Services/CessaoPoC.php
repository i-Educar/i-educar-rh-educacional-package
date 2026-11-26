<?php

namespace iEducar\Packages\BuritiRhEducacional\Services;

/**
 * PoC de cessão / substituição (TR 5.1) — dados demonstrativos no shell RH.
 * O cadastro definitivo permanece no núcleo (educar_servidor_*).
 */
final class CessaoPoC
{
    /**
     * @return list<array{servidor:string,origem:string,destino:string,motivo:string,inicio:string,fim:string,tipo:string}>
     */
    public function listar(): array
    {
        return [
            [
                'servidor' => 'Juliana Rocha',
                'origem' => 'EMEF Sul',
                'destino' => 'EMEF Centro',
                'motivo' => 'Cessão temporária — cobertura de turma',
                'inicio' => '2026-02-01',
                'fim' => '2026-07-31',
                'tipo' => 'cessão',
            ],
            [
                'servidor' => 'Marcos Lima',
                'origem' => 'EMEF Norte',
                'destino' => 'EMEF Norte (mesma)',
                'motivo' => 'Substituição — licença médica do titular',
                'inicio' => '2026-03-10',
                'fim' => '2026-04-10',
                'tipo' => 'substituição',
            ],
            [
                'servidor' => 'Patrícia Nunes',
                'origem' => 'SME — sede',
                'destino' => 'EMEF Leste',
                'motivo' => 'Lotação provisória — apoio pedagógico',
                'inicio' => '2026-01-15',
                'fim' => '2026-12-15',
                'tipo' => 'provisória',
            ],
        ];
    }
}
