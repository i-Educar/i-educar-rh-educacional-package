<?php

namespace iEducar\Packages\BuritiRhEducacional\Services;

final class IntegracaoEducacional
{
    /**
     * @return list<array{modulo:string,papel:string,url:string,status:string}>
     */
    public function mapa(): array
    {
        $links = (array) config('rh.links', []);

        return [
            [
                'modulo' => 'Servidores (módulo RH)',
                'papel' => 'Cadastro no shell; gravação em pmieducar.servidor / cadastro.pessoa.',
                'url' => '/rh-educacional/servidores',
                'status' => 'canônico no RH',
            ],
            [
                'modulo' => 'Quadro de horários',
                'papel' => 'Submenu RH — docentes/lotações alimentam a grade (TR 5.11).',
                'url' => (string) ($links['horario'] ?? '/horario-automatico'),
                'status' => 'submenu RH',
            ],
            [
                'modulo' => 'Contratações (ACT)',
                'papel' => 'Submenu RH — admissão temporária (TR 5.15).',
                'url' => (string) ($links['contratacoes'] ?? '/contratacoes-temporarias'),
                'status' => 'submenu RH',
            ],
            [
                'modulo' => 'Eventos e formação',
                'papel' => 'Submenu RH — capacitação da rede (TR 5.12).',
                'url' => (string) ($links['eventos'] ?? '/eventos-formacao'),
                'status' => 'submenu RH',
            ],
            [
                'modulo' => 'Turmas (núcleo)',
                'papel' => 'Docentes lotados × componente × horário — visão admin.',
                'url' => (string) ($links['turmas_core'] ?? '/intranet/educar_turma_lst.php'),
                'status' => 'admin',
            ],
            [
                'modulo' => 'i-Diário',
                'papel' => 'Sync lotação/quadro via API/SSO 2.12.',
                'url' => '#',
                'status' => 'via sync',
            ],
        ];
    }
}
