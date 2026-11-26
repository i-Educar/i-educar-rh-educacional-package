<?php

use App\Menu;
use App\Services\MenuCacheService;
use iEducar\Packages\BuritiLagunaAmbiente\Support\PermissaoMatriz;
use iEducar\Packages\BuritiRhEducacional\Support\Processos;
use Illuminate\Database\Migrations\Migration;

/**
 * Unificação de pessoas como opção do RH (atalho para a tela clássica do i-Educar).
 */
return new class extends Migration
{
    public function up(): void
    {
        $cadastros = Menu::query()
            ->where('title', 'Cadastros')
            ->whereIn('parent_id', Menu::query()->where('process', Processos::RAIZ)->pluck('id'))
            ->first();

        $parentId = $cadastros?->getKey()
            ?? Menu::query()->where('process', Processos::RAIZ)->value('id');

        if ($parentId === null) {
            return;
        }

        Menu::query()->updateOrCreate(['process' => Processos::UNIFICACAO], [
            'parent_id' => $parentId,
            'title' => 'Unificação de pessoas',
            'description' => 'Junta cadastros duplicados no núcleo i-Educar',
            'link' => '/intranet/educar_unifica_pessoa.php',
            'order' => 4,
            'type' => 3,
            'active' => true,
            'icon' => 'fa-compress',
        ]);

        if (class_exists(PermissaoMatriz::class)) {
            // Mesmos perfis que operam cadastro de servidores (admin, secretário, RH/ACT).
            PermissaoMatriz::conceder([Processos::UNIFICACAO], [1, 2, 11]);
        }

        if (class_exists(MenuCacheService::class)) {
            try {
                app(MenuCacheService::class)->flushAll();
            } catch (Throwable) {
            }
        }
    }

    public function down(): void
    {
        $menu = Menu::query()->where('process', Processos::UNIFICACAO)->first();
        if ($menu === null) {
            return;
        }
        \Illuminate\Support\Facades\DB::table('pmieducar.menu_tipo_usuario')
            ->where('menu_id', $menu->getKey())
            ->delete();
        $menu->delete();
    }
};
