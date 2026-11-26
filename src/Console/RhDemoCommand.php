<?php

namespace iEducar\Packages\BuritiRhEducacional\Console;

use iEducar\Packages\BuritiRhEducacional\Services\RhDemoService;
use Illuminate\Console\Command;

class RhDemoCommand extends Command
{
    protected $signature = 'rh:demo {--force : Exibe contagens da demo mesmo com núcleo povoado}';

    protected $description = 'PoC RH — valida dados demo de lotação/cessão sem gravar no núcleo';

    public function handle(RhDemoService $demo): int
    {
        $this->info('RH educacional · carga demo');
        $r = $demo->executar((bool) $this->option('force'));

        if ($r['pulado']) {
            $this->warn('  '.$r['mensagem']);

            return self::SUCCESS;
        }

        $this->line('  '.$r['mensagem']);
        $this->line(sprintf('  lotações=%d · cessões=%d', $r['lotacoes'], $r['cessoes']));

        return self::SUCCESS;
    }
}
