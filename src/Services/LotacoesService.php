<?php

namespace iEducar\Packages\BuritiRhEducacional\Services;

use iEducar\Packages\BuritiRhEducacional\Support\Acesso;
use iEducar\Packages\BuritiRhEducacional\Support\NucleoTabela;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * CRUD completo de lotações em pmieducar.servidor_alocacao.
 */
final class LotacoesService
{
    /**
     * @return list<array{id:int,servidor:string,servidor_id:int,escola:string,escola_id:int,cargo:?string,matricula:?string,inicio:string,fim:?string,carga:?float,ativo:bool}>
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
                ->limit($limite)
                ->select([
                    'a.cod_servidor_alocacao as id',
                    'p.nome as servidor',
                    's.cod_servidor as servidor_id',
                    'j.fantasia as escola',
                    'e.cod_escola as escola_id',
                    'a.cargo',
                    'a.matricula',
                    'a.data_admissao as inicio',
                    'a.data_saida as fim',
                    'a.carga_horaria as carga',
                    'a.ativo',
                ]);

            if ($escolas !== null) {
                $q->whereIn('a.ref_cod_escola', $escolas);
            }

            return $q->get()->map(static fn ($r): array => [
                'id' => (int) $r->id,
                'servidor' => (string) ($r->servidor ?? 'Servidor'),
                'servidor_id' => (int) $r->servidor_id,
                'escola' => (string) ($r->escola ?? 'Escola'),
                'escola_id' => (int) $r->escola_id,
                'cargo' => isset($r->cargo) && $r->cargo !== null ? (string) $r->cargo : null,
                'matricula' => isset($r->matricula) && $r->matricula !== null ? (string) $r->matricula : null,
                'inicio' => substr((string) ($r->inicio ?? ''), 0, 10),
                'fim' => $r->fim ? substr((string) $r->fim, 0, 10) : null,
                'carga' => $r->carga !== null ? (float) $r->carga : null,
                'ativo' => (bool) ($r->ativo ?? false),
            ])->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param  array{servidor_id:int,escola_id:int,cargo?:string,matricula?:string,data_admissao?:string,carga_horaria?:float,ano?:int,periodo?:string,hora_inicial?:string,hora_final?:string}  $dados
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

            $payload = [
                'ref_cod_servidor' => $servidorId,
                'ref_cod_escola' => $escolaId,
                'ref_ref_cod_instituicao' => $instituicao,
                'data_admissao' => $dataAdmissao,
                'carga_horaria' => isset($dados['carga_horaria']) ? (float) $dados['carga_horaria'] : 40.0,
                'ativo' => 1,
                'data_cadastro' => now(),
            ];

            if (isset($dados['cargo']) && trim((string) $dados['cargo']) !== '') {
                $payload['cargo'] = trim((string) $dados['cargo']);
                $payload['funcao'] = $payload['cargo']; // coluna legada
            }
            if (isset($dados['matricula']) && trim((string) $dados['matricula']) !== '') {
                $payload['matricula'] = trim((string) $dados['matricula']);
            }
            if (isset($dados['ano'])) {
                $payload['ano'] = (int) $dados['ano'];
            }
            if (isset($dados['periodo']) && trim((string) $dados['periodo']) !== '') {
                $payload['periodo'] = trim((string) $dados['periodo']);
            }
            if (isset($dados['hora_inicial']) && trim((string) $dados['hora_inicial']) !== '') {
                $payload['hora_inicial'] = trim((string) $dados['hora_inicial']);
            }
            if (isset($dados['hora_final']) && trim((string) $dados['hora_final']) !== '') {
                $payload['hora_final'] = trim((string) $dados['hora_final']);
            }

            $id = DB::table('pmieducar.servidor_alocacao')->insertGetId($payload, 'cod_servidor_alocacao');

            return ['ok' => true, 'id' => (int) $id, 'mensagem' => 'Lotação criada com sucesso.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'id' => null, 'mensagem' => 'Erro ao criar lotação: '.$e->getMessage()];
        }
    }

    /**
     * @param  array{cargo?:string,matricula?:string,carga_horaria?:float,periodo?:string,hora_inicial?:string,hora_final?:string}  $dados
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

            if (isset($dados['cargo'])) {
                $atualizacoes['cargo'] = trim((string) $dados['cargo']);
                $atualizacoes['funcao'] = $atualizacoes['cargo'];
            }
            if (isset($dados['matricula'])) {
                $atualizacoes['matricula'] = trim((string) $dados['matricula']);
            }
            if (isset($dados['carga_horaria'])) {
                $atualizacoes['carga_horaria'] = (float) $dados['carga_horaria'];
            }
            if (isset($dados['periodo'])) {
                $atualizacoes['periodo'] = trim((string) $dados['periodo']);
            }
            if (isset($dados['hora_inicial'])) {
                $atualizacoes['hora_inicial'] = trim((string) $dados['hora_inicial']);
            }
            if (isset($dados['hora_final'])) {
                $atualizacoes['hora_final'] = trim((string) $dados['hora_final']);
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
     * Encerrar lotação (data_saida=hoje, ativo=0).
     *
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
}
