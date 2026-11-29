<?php

use App\Menu;
use App\Services\MenuCacheService;
use iEducar\Packages\BuritiRhEducacional\Support\Processos;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $raiz = Menu::query()->where('process', Processos::RAIZ)->first();
        if ($raiz === null) {
            return;
        }

        $operacao = Menu::query()
            ->where('parent_id', $raiz->getKey())
            ->where('title', 'Operação')
            ->whereNull('process')
            ->first();

        if ($operacao === null) {
            $operacao = Menu::query()->create([
                'parent_id' => $raiz->getKey(),
                'title' => 'Operação',
                'description' => null,
                'link' => null,
                'order' => 2,
                'type' => 2,
                'process' => null,
                'active' => true,
            ]);
        }

        Menu::query()->updateOrCreate(['process' => Processos::PAPEIS], [
            'parent_id' => $operacao->getKey(),
            'title' => 'Papéis temporários',
            'description' => 'Acúmulo de perfis por prazo',
            'link' => '/papeis-temporarios',
            'order' => 3,
            'type' => 3,
            'active' => true,
            'icon' => 'fa-user-plus',
        ]);

        // Empurra ACT e eventos uma posição para baixo (ordem visual).
        Menu::query()->where('process', Processos::CONTRATACOES)->update(['order' => 4]);
        Menu::query()->where('process', Processos::EVENTOS)->update(['order' => 5]);

        $menuId = Menu::query()->where('process', Processos::PAPEIS)->value('id');
        if ($menuId !== null) {
            foreach ([1, 2] as $tipo) {
                DB::table('pmieducar.menu_tipo_usuario')->updateOrInsert(
                    ['ref_cod_tipo_usuario' => $tipo, 'menu_id' => $menuId],
                    ['visualiza' => 1, 'cadastra' => 1, 'exclui' => 1],
                );
            }
        }

        if (class_exists(MenuCacheService::class)) {
            try {
                app(MenuCacheService::class)->flushAll();
            } catch (\Throwable) {
                //
            }
        }
    }

    public function down(): void
    {
        $menuId = Menu::query()->where('process', Processos::PAPEIS)->value('id');
        if ($menuId) {
            DB::table('pmieducar.menu_tipo_usuario')->where('menu_id', $menuId)->delete();
            Menu::query()->where('id', $menuId)->delete();
        }
        Menu::query()->where('process', Processos::CONTRATACOES)->update(['order' => 3]);
        Menu::query()->where('process', Processos::EVENTOS)->update(['order' => 4]);
    }
};
