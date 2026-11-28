<?php

namespace iEducar\Packages\BuritiRhEducacional\Services;

use iEducar\Packages\BuritiRhEducacional\Support\Acesso;
use iEducar\Packages\BuritiRhEducacional\Support\NucleoTabela;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * CRUD de lotações em pmieducar.servidor_alocacao (schema real do núcleo).
 */
final class LotacoesService
{
    /**
     * @return list<array{id:int,servidor:string,servidor_id:int,escola:string,escola_id:int,cargo:?string,matricula:?string,inicio:string,fim:?string,carga:?string,ativo:bool}>
     */
    public function listar(int $limite = 100): array
    {
        if (! NucleoTabela::existe('pmieducar.servidor_alocacao')) {
            return [];
        }

        try {
            $escolas = Acesso::escolasDoUsuario();
            if ($escolas !== null && $escolas === []) {
                return [];
            }

            $q = DB::table('pmieducar.servidor_alocacao as a')
                ->join('pmieducar.servidor as s', 's.cod_servidor', '=', 'a.ref_cod_servidor')
                ->join('pmieducar.escola as e', 'e.cod_escola', '=', 'a.ref_cod_escola')
                ->leftJoin('cadastro.pessoa as p', 'p.idpes', '=', 's.cod_servidor')
                ->leftJoin('cadastro.juridica as j', 'j.idpes', '=', 'e.ref_idpes')
                ->where('s.ativo', 1)
                ->orderByDesc('a.data_admissao')
                ->limit($limite);

            $select = [
                'a.cod_servidor_alocacao as id',
                'p.nome as servidor',
                's.cod_servidor as servidor_id',
                'j.fantasia as escola',
                'e.cod_escola as escola_id',
                'a.data_admissao as inicio',
                'a.data_saida as fim',
                'a.carga_horaria as carga',
                'a.ativo',
            ];

            if ($this->temColuna('pmieducar.servidor_alocacao', 'ref_cod_servidor_funcao')
                && NucleoTabela::existe('pmieducar.servidor_funcao')
                && NucleoTabela::existe('pmieducar.funcao')) {
                $q->leftJoin('pmieducar.servidor_funcao as sf', 'sf.cod_servidor_funcao', '=', 'a.ref_cod_servidor_funcao')
                    ->leftJoin('pmieducar.funcao as f', 'f.cod_funcao', '=', 'sf.ref_cod_funcao');
                $select[] = 'f.nm_funcao as cargo';
                $select[] = 'sf.matricula as matricula';
            } else {
                $select[] = DB::raw('NULL::text as cargo');
                $select[] = DB::raw('NULL::text as matricula');
            }

            $q->select($select);

            if ($escolas !== null) {
                $q->whereIn('a.ref_cod_escola', $escolas);
            }

            return $q->get()->map(static fn ($r): array => [
                'id' => (int) $r->id,
                'servidor' => (string) ($r->servidor ?? 'Servidor'),
                'servidor_id' => (int) $r->servidor_id,
                'escola' => (string) ($r->escola ?? 'Escola'),
                'escola_id' => (int) $r->escola_id,
                'cargo' => isset($r->cargo) && $r->cargo !== null && $r->cargo !== '' ? (string) $r->cargo : null,
                'matricula' => isset($r->matricula) && $r->matricula !== null && $r->matricula !== '' ? (string) $r->matricula : null,
                'inicio' => substr((string) ($r->inicio ?? ''), 0, 10),
                'fim' => $r->fim ? substr((string) $r->fim, 0, 10) : null,
                'carga' => self::formatarCarga($r->carga ?? null),
                'ativo' => (bool) ($r->ativo ?? false),
            ])->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Docentes distintos com vínculo em modules.professor_turma no ano.
     *
     * @return list<array{servidor_id:int,nome:string,turmas:int,turmas_nomes:string}>
     */
    public function listarDocentesEmTurma(?int $ano = null): array
    {
        $ano ??= (int) date('Y');
        if (! Schema::hasTable('modules.professor_turma')) {
            return [];
        }

        try {
            $escolas = Acesso::escolasDoUsuario();
            if ($escolas !== null && $escolas === []) {
                return [];
            }

            $q = DB::table('modules.professor_turma as pt')
                ->leftJoin('cadastro.pessoa as p', 'p.idpes', '=', 'pt.servidor_id')
                ->leftJoin('pmieducar.turma as t', 't.cod_turma', '=', 'pt.turma_id')
                ->where('pt.ano', $ano)
                ->groupBy('pt.servidor_id', 'p.nome')
                ->orderBy('p.nome')
                ->select([
                    'pt.servidor_id',
                    'p.nome',
                    DB::raw('COUNT(DISTINCT pt.turma_id) as turmas'),
                    DB::raw("STRING_AGG(DISTINCT NULLIF(t.nm_turma, ''), ', ' ORDER BY NULLIF(t.nm_turma, '')) as turmas_nomes"),
                ]);

            if ($escolas !== null && Schema::hasTable('pmieducar.turma')) {
                $q->whereIn('pt.turma_id', function ($sub) use ($escolas, $ano): void {
                    $sub->select('cod_turma')
                        ->from('pmieducar.turma')
                        ->where('ativo', 1)
                        ->where('ano', $ano)
                        ->whereIn('ref_ref_cod_escola', $escolas);
                });
            }

            return $q->get()->map(static fn ($r): array => [
                'servidor_id' => (int) $r->servidor_id,
                'nome' => (string) ($r->nome ?: 'Servidor #'.$r->servidor_id),
                'turmas' => (int) $r->turmas,
                'turmas_nomes' => (string) ($r->turmas_nomes ?? ''),
            ])->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param  array{servidor_id:int,escola_id:int,cargo?:string,matricula?:string,data_admissao?:string,carga_horaria?:float|int|string,ano?:int,periodo?:string|int,hora_inicial?:string,hora_final?:string}  $dados
     * @return array{ok:bool,id:?int,mensagem:string}
     */
    public function criar(array $dados): array
    {
        try {
            if (! NucleoTabela::existe('pmieducar.servidor_alocacao')) {
                return ['ok' => false, 'id' => null, 'mensagem' => 'Núcleo indisponível.'];
            }

            $servidorId = (int) ($dados['servidor_id'] ?? 0);
            $escolaId = (int) ($dados['escola_id'] ?? 0);

            if ($servidorId <= 0 || $escolaId <= 0) {
                return ['ok' => false, 'id' => null, 'mensagem' => 'Servidor e escola são obrigatórios.'];
            }

            $escolas = Acesso::escolasDoUsuario();
            if ($escolas !== null && ! in_array($escolaId, $escolas, true)) {
                return ['ok' => false, 'id' => null, 'mensagem' => 'Escola fora do escopo permitido.'];
            }

            $instituicao = $this->instituicaoId($escolaId);
            $dataAdmissao = $this->dataOuNulo($dados['data_admissao'] ?? null) ?? now()->toDateString();
            $carga = $this->cargaParaIntervalo($dados['carga_horaria'] ?? 40);

            $payload = [
                'ref_cod_servidor' => $servidorId,
                'ref_cod_escola' => $escolaId,
                'ref_ref_cod_instituicao' => $instituicao,
                'data_admissao' => $dataAdmissao,
                'carga_horaria' => $carga,
                'ativo' => 1,
                'data_cadastro' => now(),
            ];

            if ($this->temColuna('pmieducar.servidor_alocacao', 'ano') && isset($dados['ano'])) {
                $payload['ano'] = (int) $dados['ano'];
            }

            $periodo = $this->periodoParaSmallint($dados['periodo'] ?? null);
            if ($periodo !== null && $this->temColuna('pmieducar.servidor_alocacao', 'periodo')) {
                $payload['periodo'] = $periodo;
            }

            foreach (['hora_inicial', 'hora_final'] as $campo) {
                if ($this->temColuna('pmieducar.servidor_alocacao', $campo)
                    && isset($dados[$campo])
                    && trim((string) $dados[$campo]) !== '') {
                    $payload[$campo] = trim((string) $dados[$campo]);
                }
            }

            // cargo/matricula não existem em servidor_alocacao no núcleo atual — ignora se enviados.

            $id = DB::table('pmieducar.servidor_alocacao')->insertGetId($payload, 'cod_servidor_alocacao');

            return ['ok' => true, 'id' => (int) $id, 'mensagem' => 'Lotação criada com sucesso.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'id' => null, 'mensagem' => 'Erro ao criar lotação: '.$e->getMessage()];
        }
    }

    /**
     * @param  array{cargo?:string,matricula?:string,carga_horaria?:float|int|string,periodo?:string|int,hora_inicial?:string,hora_final?:string}  $dados
     * @return array{ok:bool,mensagem:string}
     */
    public function atualizar(int $id, array $dados): array
    {
        try {
            if (! NucleoTabela::existe('pmieducar.servidor_alocacao')) {
                return ['ok' => false, 'mensagem' => 'Núcleo indisponível.'];
            }

            $lotacao = DB::table('pmieducar.servidor_alocacao')->where('cod_servidor_alocacao', $id)->first();
            if (! $lotacao) {
                return ['ok' => false, 'mensagem' => 'Lotação não encontrada.'];
            }

            $escolas = Acesso::escolasDoUsuario();
            if ($escolas !== null && ! in_array((int) $lotacao->ref_cod_escola, $escolas, true)) {
                return ['ok' => false, 'mensagem' => 'Acesso negado: lotação fora do escopo.'];
            }

            $atualizacoes = [];

            if (isset($dados['carga_horaria'])) {
                $atualizacoes['carga_horaria'] = $this->cargaParaIntervalo($dados['carga_horaria']);
            }
            $periodo = $this->periodoParaSmallint($dados['periodo'] ?? null);
            if ($periodo !== null && $this->temColuna('pmieducar.servidor_alocacao', 'periodo')) {
                $atualizacoes['periodo'] = $periodo;
            }
            foreach (['hora_inicial', 'hora_final'] as $campo) {
                if (array_key_exists($campo, $dados) && $this->temColuna('pmieducar.servidor_alocacao', $campo)) {
                    $atualizacoes[$campo] = trim((string) ($dados[$campo] ?? '')) ?: null;
                }
            }

            if ($atualizacoes === []) {
                return ['ok' => true, 'mensagem' => 'Nenhuma alteração a fazer.'];
            }

            DB::table('pmieducar.servidor_alocacao')
                ->where('cod_servidor_alocacao', $id)
                ->update($atualizacoes);

            return ['ok' => true, 'mensagem' => 'Lotação atualizada com sucesso.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'mensagem' => 'Erro ao atualizar lotação: '.$e->getMessage()];
        }
    }

    /**
     * @return array{ok:bool,mensagem:string}
     */
    public function encerrar(int $id): array
    {
        try {
            if (! NucleoTabela::existe('pmieducar.servidor_alocacao')) {
                return ['ok' => false, 'mensagem' => 'Núcleo indisponível.'];
            }

            $lotacao = DB::table('pmieducar.servidor_alocacao')->where('cod_servidor_alocacao', $id)->first();
            if (! $lotacao) {
                return ['ok' => false, 'mensagem' => 'Lotação não encontrada.'];
            }

            $escolas = Acesso::escolasDoUsuario();
            if ($escolas !== null && ! in_array((int) $lotacao->ref_cod_escola, $escolas, true)) {
                return ['ok' => false, 'mensagem' => 'Acesso negado: lotação fora do escopo.'];
            }

            DB::table('pmieducar.servidor_alocacao')
                ->where('cod_servidor_alocacao', $id)
                ->update([
                    'data_saida' => now()->toDateString(),
                    'ativo' => 0,
                ]);

            return ['ok' => true, 'mensagem' => 'Lotação encerrada com sucesso.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'mensagem' => 'Erro ao encerrar lotação: '.$e->getMessage()];
        }
    }

    private function instituicaoId(?int $escolaId): int
    {
        try {
            if ($escolaId && NucleoTabela::existe('pmieducar.escola')) {
                $id = DB::table('pmieducar.escola')->where('cod_escola', $escolaId)->value('ref_cod_instituicao');
                if ($id) {
                    return (int) $id;
                }
            }
            if (NucleoTabela::existe('pmieducar.instituicao')) {
                $id = DB::table('pmieducar.instituicao')->where('ativo', 1)->orderBy('cod_instituicao')->value('cod_instituicao');
                if ($id) {
                    return (int) $id;
                }
            }
        } catch (Throwable) {
        }

        return 1;
    }

    private function dataOuNulo(mixed $valor): ?string
    {
        if (! is_string($valor) || trim($valor) === '') {
            return null;
        }
        $v = trim($valor);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return $v;
        }
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $v, $m)) {
            return "{$m[3]}-{$m[2]}-{$m[1]}";
        }

        return null;
    }

    private function temColuna(string $tabela, string $coluna): bool
    {
        try {
            return Schema::hasColumn($tabela, $coluna);
        } catch (Throwable) {
            return false;
        }
    }

    /** @return string intervalo PostgreSQL HH:MM:SS */
    private function cargaParaIntervalo(mixed $valor): string
    {
        if (is_numeric($valor)) {
            $h = max(1, min(60, (int) $valor));

            return sprintf('%02d:00:00', $h);
        }
        $s = trim((string) $valor);
        if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $s)) {
            return strlen($s) === 5 ? $s.':00' : $s;
        }

        return '40:00:00';
    }

    private function periodoParaSmallint(mixed $valor): ?int
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        if (is_numeric($valor)) {
            return (int) $valor;
        }
        $map = [
            'matutino' => 1,
            'vespertino' => 2,
            'noturno' => 3,
            'integral' => 4,
        ];
        $k = mb_strtolower(trim((string) $valor));

        return $map[$k] ?? null;
    }

    private static function formatarCarga(mixed $carga): ?string
    {
        if ($carga === null || $carga === '') {
            return null;
        }
        $s = (string) $carga;
        // "00:00:40" / "40:00:00" / DateInterval-like
        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $s, $m)) {
            $h = (int) $m[1];
            $min = (int) $m[2];
            if ($h === 0 && $min > 0) {
                return $min.'h';
            }

            return $h.($min > 0 ? ':'.sprintf('%02d', $min) : '').'h';
        }

        return $s;
    }
}
