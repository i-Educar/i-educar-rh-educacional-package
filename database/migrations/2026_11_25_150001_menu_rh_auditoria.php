<?php

use App\Menu;
use App\Services\MenuCacheService;
use iEducar\Packages\BuritiRhEducacional\Support\Processos;
use iEducar\Packages\BuritiLagunaAmbiente\Support\PermissaoMatriz;
use Illuminate\Database\Migrations\Migration;

/**
 * Completa o grupo Auditoria do shell RH (folha + ACL).
 */
return new class extends Migration
{
    public function up(): void
    {
        $raiz = Menu::query()->where('process', Processos::RAIZ)->first();
        if ($raiz === null) {
            return;
        }

        $auditoria = Menu::query()
            ->where('parent_id', $raiz->getKey())
            ->where('title', 'Auditoria')
            ->first();

        if ($auditoria === null) {
            $auditoria = Menu::query()->updateOrCreate(
                ['parent_id' => $raiz->getKey(), 'title' => 'Auditoria'],
                [
                    'order' => 4,
                    'type' => 2,
                    'process' => null,
                    'active' => true,
                    'link' => null,
                    'description' => 'Grupo ACL — Auditoria',
                ],
            );
        }

        Menu::query()->updateOrCreate(['process' => Processos::AUDITORIA], [
            'parent_id' => $auditoria->getKey(),
            'title' => 'Histórico no núcleo',
            'description' => 'Índice clássico de servidores (educar_servidores_index) — preservado',
            'link' => '/intranet/educar_servidores_index.php',
            'order' => 1,
            'type' => 3,
            'active' => true,
        ]);

        if (class_exists(PermissaoMatriz::class)) {
            PermissaoMatriz::conceder(
                [Processos::AUDITORIA],
                [1, 2, 3, 4, 5],
                processosSomenteVisualiza: [Processos::AUDITORIA],
            );
        }

        if (class_exists(MenuCacheService::class)) {
            app(MenuCacheService::class)->flushAll();
        }
    }

    public function down(): void
    {
        Menu::query()->where('process', Processos::AUDITORIA)->delete();
        if (class_exists(MenuCacheService::class)) {
            app(MenuCacheService::class)->flushAll();
        }
    }
};
