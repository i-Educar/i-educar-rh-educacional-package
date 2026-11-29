<?php

namespace iEducar\Packages\BuritiRhEducacional\Services;

use iEducar\Packages\BuritiRhEducacional\Support\Acesso;
use iEducar\Packages\BuritiRhEducacional\Support\NucleoTabela;
use Illuminate\Support\Facades\DB;
use Throwable;

final class PainelRh
{
    /** @return array{servidores:int,escolas:int,turmas:int,fonte:string} */
    public function contagens(): array
    {
        $fonte = 'demo';
        $servidores = 0;
        $escolas = 0;
        $turmas = 0;
        $escopo = Acesso::escolasDoUsuario();

        try {
            if (NucleoTabela::existe('pmieducar.servidor')) {
                $q = DB::table('pmieducar.servidor as s')->where('s.ativo', 1);
                if ($escopo !== null) {
                    if ($escopo === [] || ! NucleoTabela::existe('pmieducar.servidor_alocacao')) {
                        $servidores = 0;
                    } else {
                        $q->whereExists(function ($sub) use ($escopo): void {
                            $sub->select(DB::raw(1))
                                ->from('pmieducar.servidor_alocacao as a')
                                ->whereColumn('a.ref_cod_servidor', 's.cod_servidor')
                                ->where('a.ativo', 1)
                                ->whereIn('a.ref_cod_escola', $escopo);
                        });
                        $servidores = (int) $q->count();
                    }
                } else {
                    $servidores = (int) $q->count();
                }
                $fonte = 'pmieducar';
            }

            if (NucleoTabela::existe('pmieducar.escola')) {
                $eq = DB::table('pmieducar.escola')->where('ativo', 1);
                if ($escopo !== null) {
                    $escolas = $escopo === [] ? 0 : (int) $eq->whereIn('cod_escola', $escopo)->count();
                } else {
                    $escolas = (int) $eq->count();
                }
            }

            if (NucleoTabela::existe('pmieducar.turma') && Acesso::isAdmin()) {
                $tq = DB::table('pmieducar.turma')->where('ativo', 1);
                if ($escopo !== null && $escopo !== []) {
                    $tq->whereIn('ref_ref_cod_escola', $escopo);
                }
                $turmas = (int) $tq->count();
            }
        } catch (Throwable) {
            // demo
        }

        if ($fonte === 'demo' && $servidores === 0) {
            $servidores = 128;
            $escolas = 18;
            $turmas = Acesso::isAdmin() ? 240 : 0;
        }

        return compact('servidores', 'escolas', 'turmas', 'fonte');
    }

    /** @return list<array{titulo:string,texto:string,url:string,icone:string}> */
    public function atalhos(): array
    {
        $menu = Acesso::permiteMenu();
        $todos = [
            ['chave' => 'servidores', 'titulo' => 'Servidores', 'texto' => 'Cadastro no módulo RH (sincroniza com o núcleo).', 'url' => '/rh-educacional/servidores', 'icone' => 'fa-id-badge'],
            ['chave' => 'lotacoes', 'titulo' => 'Lotações', 'texto' => 'Vínculo servidor × escola × cargo.', 'url' => '/rh-educacional/lotacoes', 'icone' => 'fa-building'],
            ['chave' => 'cessoes', 'titulo' => 'Cessões / substituições', 'texto' => 'Movimentações temporárias.', 'url' => '/rh-educacional/cessoes', 'icone' => 'fa-exchange'],
            ['chave' => 'unificacao', 'titulo' => 'Unificação de pessoas', 'texto' => 'Junta cadastros duplicados no núcleo i-Educar.', 'url' => '/intranet/educar_unifica_pessoa.php', 'icone' => 'fa-compress'],
            ['chave' => 'horario', 'titulo' => 'Quadro de horários', 'texto' => 'Grade e publicação (TR 5.11).', 'url' => '/horario-automatico', 'icone' => 'fa-calendar'],
            ['chave' => 'papeis', 'titulo' => 'Papéis temporários', 'texto' => 'Acúmulo de perfis por prazo.', 'url' => '/papeis-temporarios', 'icone' => 'fa-user-plus'],
            ['chave' => 'contratacoes', 'titulo' => 'Contratações (ACT)', 'texto' => 'Processos seletivos (TR 5.15).', 'url' => '/contratacoes-temporarias', 'icone' => 'fa-file-text-o'],
            ['chave' => 'eventos', 'titulo' => 'Eventos e formação', 'texto' => 'Capacitação da rede (TR 5.12).', 'url' => '/eventos-formacao', 'icone' => 'fa-graduation-cap'],
        ];
        if ($menu['integracoes'] ?? false) {
            $todos[] = ['chave' => 'integracoes', 'titulo' => 'Turmas e ecossistema', 'texto' => 'Mapa admin: turmas, i-Diário, motores.', 'url' => '/rh-educacional/integracoes', 'icone' => 'fa-sitemap'];
        }

        return array_values(array_map(
            static fn (array $a): array => [
                'titulo' => $a['titulo'],
                'texto' => $a['texto'],
                'url' => $a['url'],
                'icone' => $a['icone'],
            ],
            array_filter($todos, static fn (array $a): bool => (bool) ($menu[$a['chave']] ?? false)),
        ));
    }
}
