<?php

namespace iEducar\Packages\BuritiRhEducacional\Providers;

use iEducar\Packages\BuritiRhEducacional\Console\RhDemoCommand;
use iEducar\Packages\BuritiRhEducacional\Support\Acesso;
use iEducar\Packages\BuritiRhEducacional\Support\Identidade;
use iEducar\Packages\BuritiRhEducacional\Support\MenuFluxo;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class RhEducacionalServiceProvider extends ServiceProvider
{
    public const string PACKAGE = 'buriti/i-educar-rh-educacional-package';

    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__, 2).'/config/rh.php', 'rh');

        // Fora de runningInConsole(): o check do Ambiente Laguna (HTTP) usa Artisan::all().
        $this->commands([RhDemoCommand::class]);
    }

    public function boot(): void
    {
        if (class_exists(\iEducar\Packages\BuritiLagunaAmbiente\Support\BuritiUi::class)) {
            \iEducar\Packages\BuritiLagunaAmbiente\Support\BuritiUi::registrar();
        }

        $root = dirname(__DIR__, 2);
        $this->loadViewsFrom($root.'/resources/views', 'rh');

        if (class_exists(\App\Support\PublicModuleRegistry::class)) {
            \App\Support\PublicModuleRegistry::register('rh-educacional', [
                'package' => self::PACKAGE,
                'titulo' => (string) config('rh.public.titulo', 'RH / Servidores'),
                'url' => static fn (): ?string => (string) config('rh.public.url', '/rh-educacional'),
                'icone' => Identidade::ICONE,
                'css_class' => 'public-module',
                'aparecer_na_home' => (bool) config('rh.public.aparecer_na_home', false),
                'ordem' => (int) config('rh.public.ordem', 20),
            ]);
        }

        if ($this->app->runningInConsole()) {
            if (class_exists(\App\Support\Tenancy\PackageTenant::class)
                && \App\Support\Tenancy\PackageTenant::allows(self::PACKAGE)) {
                $this->loadMigrationsFrom($root.'/database/migrations');
            } elseif (! class_exists(\App\Support\Tenancy\PackageTenant::class)) {
                $this->loadMigrationsFrom($root.'/database/migrations');
            }
        }

        Route::middleware([
            'web',
            'ieducar.navigation',
            'ieducar.footer',
            'ieducar.xssbypass',
            'ieducar.suspended',
            'auth',
            'ieducar.checkresetpassword',
        ])->group($root.'/routes/web.php');

        View::composer('rh::*', function ($view): void {
            $view->with('identidade', Identidade::tokens());
            $view->with('menuGrupos', MenuFluxo::grupos(Acesso::permiteMenu()));
        });
    }
}
