<?php

use App\Menu;
use App\Services\MenuCacheService;
use iEducar\Packages\BuritiRhEducacional\Support\Processos;
use iEducar\Packages\BuritiLagunaAmbiente\Support\PermissaoMatriz;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Shell RH sob Servidores (process 71).
 * Não remove educar_servidor_* — Cadastro (núcleo) continua apontando para a lista clássica.
 * O link do menu raiz Servidores passa a abrir /rh-educacional.
 */
return new class extends Migration
{
    public function up(): void
    {
        $servidores = Menu::query()
            ->whereNull('parent_id')
            ->where(function ($q) {
                $q->where('process', 71)->orWhere('title', 'Servidores');
            })
            ->first();

        if ($servidores === null) {
            return;
        }

        // Entrada "Servidores" → shell RH (núcleo permanece acessível via submenu).
        $servidores->fill([
            'link' => '/rh-educacional',
            'description' => 'RH educacional — servidores, lotação, horário e contratações',
            'icon' => $servidores->icon ?: 'fa-users',
        ])->save();

        $raiz = Menu::query()->updateOrCreate(['process' => Processos::RAIZ], [
            'parent_id' => $servidores->getKey(),
            'title' => 'RH educacional',
            'description' => 'Painel RH Laguna (TR 5.1 + 5.11 + 5.15)',
            'link' => '/rh-educacional',
            'icon' => 'fa-users',
            'order' => 1,
            'type' => 2,
            'active' => true,
        ]);

        $grupos = [
            'Cadastros' => 1,
            'Operação' => 2,
            'Relatórios' => 3,
            'Auditoria' => 4,
        ];
        $ids = [];
        foreach ($grupos as $titulo => $ordem) {
            $g = Menu::query()->updateOrCreate(
                ['parent_id' => $raiz->getKey(), 'title' => $titulo],
                [
                    'order' => $ordem,
                    'type' => 2,
                    'process' => null,
                    'active' => true,
                    'link' => null,
                    'description' => 'Grupo ACL — '.$titulo,
                ],
            );
            $ids[$titulo] = $g->getKey();
        }

        Menu::query()
            ->where('parent_id', $raiz->getKey())
            ->whereNotNull('process')
            ->whereIn('process', Processos::todos())
            ->delete();

        $links = [
            'cadastro' => '/intranet/educar_servidor_lst.php',
            'horario' => '/horario-automatico',
            'contratacoes' => '/contratacoes-temporarias',
            'eventos' => '/eventos-formacao',
        ];

        $folhas = [
            [Processos::CADASTRO_CORE, $ids['Cadastros'], 'Cadastro (núcleo)', $links['cadastro'], 'Telas clássicas educar_servidor_* — preservadas', 1],
            [Processos::LOTACOES, $ids['Cadastros'], 'Lotações', '/rh-educacional/lotacoes', 'Lotação servidor × escola (PoC 5.1)', 2],
            [Processos::CESSOES, $ids['Cadastros'], 'Cessões / substituições', '/rh-educacional/cessoes', 'Movimentações temporárias (PoC 5.1)', 3],
            [Processos::PAINEL, $ids['Operação'], 'Painel RH', '/rh-educacional', 'Visão geral do RH', 1],
            [Processos::HORARIO, $ids['Operação'], 'Quadro de horários', $links['horario'], 'Horário automático (TR 5.11)', 2],
            [Processos::CONTRATACOES, $ids['Operação'], 'Contratações (ACT)', $links['contratacoes'], 'Contratações temporárias (TR 5.15)', 3],
            [Processos::EVENTOS, $ids['Operação'], 'Eventos e formação', $links['eventos'], 'Capacitação da rede', 4],
            [Processos::INTEGRACOES, $ids['Relatórios'], 'Integrações educacionais', '/rh-educacional/integracoes', 'Mapa turmas / horário / ACT / i-Diário', 1],
        ];

        foreach ($folhas as [$processo, $pai, $titulo, $link, $descricao, $ordem]) {
            Menu::query()->updateOrCreate(['process' => $processo], [
                'parent_id' => $pai,
                'title' => $titulo,
                'description' => $descricao,
                'link' => $link,
                'order' => $ordem,
                'type' => 3,
                'active' => true,
            ]);
        }

        $tiposComAcesso = [1, 2, 3, 4, 5];
        if (class_exists(PermissaoMatriz::class)) {
            PermissaoMatriz::revogarForaDe(Processos::todos(), $tiposComAcesso);
            PermissaoMatriz::conceder(
                Processos::todos(),
                $tiposComAcesso,
                processosSomenteVisualiza: [Processos::INTEGRACOES],
            );
        }

        if (class_exists(MenuCacheService::class)) {
            app(MenuCacheService::class)->flushAll();
        }
    }

    public function down(): void
    {
        $servidores = Menu::query()
            ->whereNull('parent_id')
            ->where(function ($q) {
                $q->where('process', 71)->orWhere('title', 'Servidores');
            })
            ->first();

        if ($servidores !== null) {
            $servidores->fill([
                'link' => '/intranet/educar_servidores_index.php',
            ])->save();
        }

        $raiz = Menu::query()->where('process', Processos::RAIZ)->first();
        if ($raiz === null) {
            return;
        }

        $grupos = Menu::query()->where('parent_id', $raiz->getKey())->pluck('id');
        $folhas = Menu::query()->whereIn('parent_id', $grupos)->pluck('id');
        $ids = $folhas->merge($grupos)->push($raiz->getKey());

        DB::table('pmieducar.menu_tipo_usuario')->whereIn('menu_id', $ids)->delete();
        Menu::query()->whereIn('id', $folhas)->delete();
        Menu::query()->whereIn('id', $grupos)->delete();
        $raiz->delete();

        if (class_exists(MenuCacheService::class)) {
            app(MenuCacheService::class)->flushAll();
        }
    }
};
