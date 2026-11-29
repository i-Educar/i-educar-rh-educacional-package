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
                    // Atalho: emissão fica na ficha do servidor (?destino=documentos na lista).
                    $item('documentos', 'Documentos', '/rh-educacional/servidores?destino=documentos', 'fa-file-pdf-o'),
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

    /** Marca só o item mais específico — Painel não fica ativo em toda subrota. */
    public static function itemAtivo(string $chave, string $url): bool
    {
        $req = request();
        $path = parse_url($url, PHP_URL_PATH) ?: $url;
        $path = ltrim((string) $path, '/');

        return match ($chave) {
            'painel' => $req->is('rh-educacional'),
            'documentos' => $req->is('rh-educacional/servidores')
                && $req->query('destino') === 'documentos',
            'servidores' => ($req->is('rh-educacional/servidores') || $req->is('rh-educacional/servidores/*'))
                && $req->query('destino') !== 'documentos',
            'horario' => $req->is('horario-automatico', 'horario-automatico/*'),
            'papeis' => $req->is('papeis-temporarios', 'papeis-temporarios/*'),
            'contratacoes' => $req->is('contratacoes-temporarias', 'contratacoes-temporarias/*'),
            'eventos' => $req->is('eventos-formacao', 'eventos-formacao/*'),
            'unificacao' => $req->is('intranet/educar_unifica_pessoa.php'),
            default => $path !== '' && ($req->is($path) || $req->is($path.'/*')),
        };
    }
}
