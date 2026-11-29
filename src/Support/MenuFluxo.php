<?php

namespace iEducar\Packages\BuritiRhEducacional\Support;

final class MenuFluxo
{
    /**
     * @param  array<string, bool>  $permite
     * @return list<array{nome:string,itens:list<array{rotulo:string,url:string,icone:string,chave:string}>}>
     */
    public static function grupos(array $permite = []): array
    {
        $item = static function (string $chave, string $rotulo, string $url, string $icone) use ($permite): ?array {
            if (! ($permite[$chave] ?? true)) {
                return null;
            }

            return compact('chave', 'rotulo', 'url', 'icone');
        };
        $filtrar = static fn (array $itens): array => array_values(array_filter($itens));

        return array_values(array_filter([
            [
                'nome' => 'Cadastros',
                'itens' => $filtrar([
                    $item('servidores', 'Servidores', '/rh-educacional/servidores', 'fa-id-badge'),
                    $item('lotacoes', 'Lotações', '/rh-educacional/lotacoes', 'fa-building'),
                    $item('afastamentos', 'Afastamentos', '/rh-educacional/afastamentos', 'fa-calendar-times-o'),
                    $item('cessoes', 'Cessões / substituições', '/rh-educacional/cessoes', 'fa-exchange'),
                    $item('unificacao', 'Unificação de pessoas', '/intranet/educar_unifica_pessoa.php', 'fa-compress'),
                ]),
            ],
            [
                'nome' => 'Operação',
                'itens' => $filtrar([
                    $item('painel', 'Painel RH', '/rh-educacional', 'fa-th-large'),
                    $item('documentos', 'Documentos', '/rh-educacional/servidores', 'fa-file-pdf-o'),
                    $item('horario', 'Quadro de horários', '/horario-automatico', 'fa-calendar'),
                    $item('papeis', 'Papéis temporários', '/papeis-temporarios', 'fa-user-plus'),
                    $item('contratacoes', 'Contratações (ACT)', '/contratacoes-temporarias', 'fa-file-text-o'),
                    $item('eventos', 'Eventos e formação', '/eventos-formacao', 'fa-graduation-cap'),
                ]),
            ],
            [
                'nome' => 'Relatórios',
                'itens' => $filtrar([
                    $item('integracoes', 'Turmas e ecossistema', '/rh-educacional/integracoes', 'fa-sitemap'),
                ]),
            ],
            [
                'nome' => 'Auditoria',
                'itens' => $filtrar([
                    $item('auditoria', 'Auditoria RH', '/rh-educacional/auditoria', 'fa-history'),
                ]),
            ],
        ], static fn (array $g): bool => $g['itens'] !== []));
    }
}
