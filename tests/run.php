#!/usr/bin/env php
<?php

declare(strict_types=1);

require __DIR__.'/../src/Support/Processos.php';
require __DIR__.'/../src/Support/Identidade.php';
require __DIR__.'/../src/Support/MenuFluxo.php';
require __DIR__.'/../src/Services/CessaoPoC.php';
require __DIR__.'/../src/Services/LotacaoPoC.php';

$ok = 0;
$fail = 0;
$assert = static function (bool $c, string $m) use (&$ok, &$fail): void {
    echo ($c ? '  OK  ' : ' FAIL ').$m."\n";
    $c ? $ok++ : $fail++;
};

use iEducar\Packages\BuritiRhEducacional\Services\CessaoPoC;
use iEducar\Packages\BuritiRhEducacional\Services\LotacaoPoC;
use iEducar\Packages\BuritiRhEducacional\Support\Identidade;
use iEducar\Packages\BuritiRhEducacional\Support\MenuFluxo;
use iEducar\Packages\BuritiRhEducacional\Support\Processos;

$assert(count(Processos::todos()) >= 11, 'Processos::todos cobre painel até unificação');
$assert(in_array(Processos::UNIFICACAO, Processos::todos(), true), 'processo unificação presente');
$assert(Processos::RAIZ === 883000, 'RAIZ = 883000');

$tok = Identidade::tokens();
$assert(($tok['icone'] ?? '') === 'fa-users', 'Identidade icone');

$permite = [
    'painel' => true,
    'servidores' => true,
    'lotacoes' => true,
    'cessoes' => true,
    'horario' => true,
    'contratacoes' => true,
    'eventos' => true,
    'integracoes' => false,
    'auditoria' => false,
];
$grupos = MenuFluxo::grupos($permite);
$nomes = array_column($grupos, 'nome');
$assert(in_array('Cadastros', $nomes, true), 'MenuFluxo Cadastros');
$assert(in_array('Operação', $nomes, true), 'MenuFluxo Operação');
$assert(! in_array('Relatórios', $nomes, true), 'Relatórios oculto sem permissão');
$assert(! in_array('Auditoria', $nomes, true), 'Auditoria oculta sem permissão');

$itens = [];
foreach ($grupos as $g) {
    foreach ($g['itens'] as $i) {
        $itens[] = $i['url'];
    }
}
$assert(in_array('/rh-educacional/servidores', $itens, true), 'link servidores interno');
$assert(! in_array('/intranet/educar_servidor_lst.php', $itens, true), 'sem botão núcleo');
$assert(in_array('/horario-automatico', $itens, true), 'submenu horário');
$assert(in_array('/contratacoes-temporarias', $itens, true), 'submenu ACT');
$assert(in_array('/eventos-formacao', $itens, true), 'submenu eventos');

$demoLot = (new LotacaoPoC)->demo();
$assert(count($demoLot) >= 3, 'demo lotações >= 3');
$ces = (new CessaoPoC)->listar();
$assert(count($ces) >= 2, 'cessões demo >= 2');

$admin = MenuFluxo::grupos(array_merge($permite, ['integracoes' => true, 'auditoria' => true]));
$assert(in_array('Relatórios', array_column($admin, 'nome'), true), 'admin vê Relatórios');
$assert(in_array('Auditoria', array_column($admin, 'nome'), true), 'admin vê Auditoria');

echo "\nResultado: $ok ok, $fail falhas\n";
exit($fail > 0 ? 1 : 0);
