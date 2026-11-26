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
        $raiz = Menu::query()->where('process', Processos::RAIZ)->first()
            ?? Menu::query()->where('process', 883000)->first();

        if ($raiz === null) {
            return;
        }

        $afastamentos = defined(Processos::class.'::AFASTAMENTOS')
            ? Processos::AFASTAMENTOS
            : 883011;
        $documentos = defined(Processos::class.'::DOCUMENTOS')
            ? Processos::DOCUMENTOS
            : 883012;

        Menu::query()->updateOrCreate(['process' => $afastamentos], [
            'parent_id' => $raiz->getKey(),
            'title' => 'Afastamentos e licenças',
            'description' => 'Licenças, afastamentos e retorno ao trabalho',
            'link' => '/rh-educacional/afastamentos',
            'icon' => 'fa-calendar-times-o',
            'order' => 4,
            'type' => 2,
            'active' => true,
        ]);

        Menu::query()->updateOrCreate(['process' => $documentos], [
            'parent_id' => $raiz->getKey(),
            'title' => 'Documentos RH',
            'description' => 'Declarações e comprovantes do servidor',
            'link' => '/rh-educacional/servidores',
            'icon' => 'fa-file-pdf-o',
            'order' => 5,
            'type' => 2,
            'active' => true,
        ]);

        $processos = [$afastamentos, $documentos];
        if (class_exists(\iEducar\Packages\BuritiLagunaAmbiente\Support\PermissaoMatriz::class)) {
            \iEducar\Packages\BuritiLagunaAmbiente\Support\PermissaoMatriz::conceder($processos);
        } else {
            $tipos = DB::table('pmieducar.tipo_usuario')->where('ativo', 1)->get(['cod_tipo_usuario']);
            foreach ($tipos as $tipo) {
                foreach ($processos as $processo) {
                    $menuId = Menu::query()->where('process', $processo)->value('id');
                    if ($menuId === null) {
                        continue;
                    }
                    DB::table('pmieducar.menu_tipo_usuario')->updateOrInsert(
                        ['ref_cod_tipo_usuario' => $tipo->cod_tipo_usuario, 'menu_id' => $menuId],
                        ['cadastra' => 1, 'visualiza' => 1, 'exclui' => 0],
                    );
                }
            }
        }

        if (class_exists(MenuCacheService::class)) {
            app(MenuCacheService::class)->flushAll();
        }
    }

    public function down(): void
    {
        $processos = [883011, 883012];
        $ids = Menu::query()->whereIn('process', $processos)->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('pmieducar.menu_tipo_usuario')->whereIn('menu_id', $ids)->delete();
            Menu::query()->whereIn('id', $ids)->delete();
        }
        if (class_exists(MenuCacheService::class)) {
            app(MenuCacheService::class)->flushAll();
        }
    }
};
