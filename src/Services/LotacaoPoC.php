<?php

namespace iEducar\Packages\BuritiRhEducacional\Services;

use iEducar\Packages\BuritiRhEducacional\Support\Acesso;
use iEducar\Packages\BuritiRhEducacional\Support\NucleoTabela;
use Illuminate\Support\Facades\DB;
use Throwable;

final class LotacaoPoC
{
    /**
     * @return list<array{servidor:string,escola:string,cargo:string,inicio:string,fim:?string,status:string}>
     */
    public function listar(int $limite = 40): array
    {
        $doCore = $this->doCore($limite);
        if ($doCore !== []) {
            return $doCore;
        }

        if (! (bool) config('rh.seed_demo_se_vazio', true)) {
            return [];
        }

        return $this->filtrarEscopoEscola($this->demo());
    }

    /**
     * @return list<array{servidor:string,escola:string,cargo:string,inicio:string,fim:?string,status:string}>
     */
    public function demo(): array
    {
        return [
            ['servidor' => 'Ana Paula Ferreira', 'escola' => 'EMEF Centro', 'cargo' => 'Professor — Anos iniciais', 'inicio' => '2024-02-01', 'fim' => null, 'status' => 'ativa'],
            ['servidor' => 'Carlos Mendes', 'escola' => 'EMEF Norte', 'cargo' => 'Coordenador pedagógico', 'inicio' => '2023-08-15', 'fim' => null, 'status' => 'ativa'],
            ['servidor' => 'Juliana Rocha', 'escola' => 'EMEF Sul', 'cargo' => 'Professor — Matemática', 'inicio' => '2022-03-01', 'fim' => '2025-12-31', 'status' => 'cessão prevista'],
            ['servidor' => 'Roberto Alves', 'escola' => 'EMEF Centro', 'cargo' => 'Diretor', 'inicio' => '2021-01-10', 'fim' => null, 'status' => 'ativa'],
        ];
    }

    /**
     * @return list<array{servidor:string,escola:string,cargo:string,inicio:string,fim:?string,status:string}>
     */
    private function doCore(int $limite): array
    {
        try {
            if (! NucleoTabela::existe('pmieducar.servidor')) {
                return [];
            }

            $escolas = Acesso::escolasDoUsuario();
            if ($escolas !== null && $escolas === []) {
                return [];
            }

            if (! NucleoTabela::existe('pmieducar.servidor_alocacao')) {
                return $this->servidoresBasicos($limite);
            }

            $q = DB::table('pmieducar.servidor_alocacao as a')
                ->join('pmieducar.servidor as s', 's.cod_servidor', '=', 'a.ref_cod_servidor')
                ->join('pmieducar.escola as e', 'e.cod_escola', '=', 'a.ref_cod_escola')
                ->leftJoin('cadastro.juridica as j', 'j.idpes', '=', 'e.ref_idpes')
                ->leftJoin('cadastro.pessoa as p', 'p.idpes', '=', 's.cod_servidor')
                ->where('a.ativo', 1)
                ->where('s.ativo', 1)
                ->orderByDesc('a.data_admissao')
                ->limit($limite)
                ->select([
                    'p.nome as servidor',
                    'j.fantasia as escola',
                    'a.data_admissao as inicio',
                    'a.data_saida as fim',
                    'a.ref_cod_escola',
                ]);

            if ($escolas !== null) {
                $q->whereIn('a.ref_cod_escola', $escolas);
            }

            return $q->get()->map(static function ($r): array {
                $fim = $r->fim ? (string) $r->fim : null;
                $ativa = $fim === null || $fim >= date('Y-m-d');

                return [
                    'servidor' => (string) ($r->servidor ?? '—'),
                    'escola' => (string) ($r->escola ?? '—'),
                    'cargo' => 'Alocação (core)',
                    'inicio' => substr((string) ($r->inicio ?? ''), 0, 10) ?: '—',
                    'fim' => $fim ? substr($fim, 0, 10) : null,
                    'status' => $ativa ? 'ativa' : 'encerrada',
                ];
            })->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return list<array{servidor:string,escola:string,cargo:string,inicio:string,fim:?string,status:string}>
     */
    private function servidoresBasicos(int $limite): array
    {
        try {
            $q = DB::table('pmieducar.servidor as s')
                ->leftJoin('cadastro.pessoa as p', 'p.idpes', '=', 's.cod_servidor')
                ->where('s.ativo', 1)
                ->limit($limite)
                ->select(['p.nome as nome', 's.cod_servidor']);

            return $q->get()->map(static fn ($r): array => [
                'servidor' => (string) ($r->nome ?? $r->cod_servidor),
                'escola' => '—',
                'cargo' => 'Servidor ativo',
                'inicio' => '—',
                'fim' => null,
                'status' => 'ativa',
            ])->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param  list<array{servidor:string,escola:string,cargo:string,inicio:string,fim:?string,status:string}>  $lista
     * @return list<array{servidor:string,escola:string,cargo:string,inicio:string,fim:?string,status:string}>
     */
    private function filtrarEscopoEscola(array $lista): array
    {
        $escolas = Acesso::escolasDoUsuario();
        if ($escolas === null) {
            return $lista;
        }
        // Demo sem cod_escola: usuário escolar vê só a primeira escola demo.
        return array_values(array_slice($lista, 0, max(1, count($lista) - 1)));
    }
}
