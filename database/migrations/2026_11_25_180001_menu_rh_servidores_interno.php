<?php

use App\Menu;
use App\Services\MenuCacheService;
use iEducar\Packages\BuritiRhEducacional\Support\Processos;
use iEducar\Packages\BuritiLagunaAmbiente\Support\PermissaoMatriz;
use Illuminate\Database\Migrations\Migration;

/**
 * Cadastro interno no RH (sem ponte "núcleo") + auditoria interna + integrações admin-only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Menu::query()->where('process', Processos::CADASTRO_CORE)->update([
            'title' => 'Servidores',
            'link' => '/rh-educacional/servidores',
            'description' => 'Cadastro no módulo RH (sincroniza com o núcleo)',
        ]);

        Menu::query()->where('process', Processos::AUDITORIA)->update([
            'title' => 'Auditoria RH',
            'link' => '/rh-educacional/auditoria',
            'description' => 'Auditoria do shell RH (administradores)',
        ]);

        Menu::query()->where('process', Processos::INTEGRACOES)->update([
            'title' => 'Turmas e ecossistema',
            'link' => '/rh-educacional/integracoes',
            'description' => 'Mapa admin — turmas, i-Diário, motores',
        ]);

        if (class_exists(PermissaoMatriz::class)) {
            // Integrações + auditoria: só tipos privilegiados com visualização.
            PermissaoMatriz::conceder(
                [Processos::INTEGRACOES, Processos::AUDITORIA],
                [1, 2],
                processosSomenteVisualiza: [Processos::INTEGRACOES, Processos::AUDITORIA],
            );
            PermissaoMatriz::revogarForaDe(
                [Processos::INTEGRACOES, Processos::AUDITORIA],
                [1, 2],
            );
        }

        if (class_exists(MenuCacheService::class)) {
            app(MenuCacheService::class)->flushAll();
        }
    }

    public function down(): void
    {
        Menu::query()->where('process', Processos::CADASTRO_CORE)->update([
            'link' => '/intranet/educar_servidor_lst.php',
            'title' => 'Cadastro (núcleo)',
        ]);
    }
};
