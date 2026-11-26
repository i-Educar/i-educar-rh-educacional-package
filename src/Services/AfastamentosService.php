<?php

namespace iEducar\Packages\BuritiRhEducacional\Services;

use iEducar\Packages\BuritiRhEducacional\Support\Acesso;
use iEducar\Packages\BuritiRhEducacional\Support\NucleoTabela;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * CRUD de afastamentos em pmieducar.servidor_afastamento.
 */
final class AfastamentosService
{
    /**
     * @return list<array{id:int,servidor:string,servidor_id:int,motivo:string,motivo_id:int,data_saida:string,data_retorno:?string,ativo:bool}>
     */
    public function listar(int $limite = 100): array
    {
        if (! NucleoTabela::existe('pmieducar.servidor_afastamento')) {
            return [];
        }

        try {
            $escolas = Acesso::escolasDoUsuario();
            if ($escolas !== null && $escolas === []) {
                return [];
            }

            $q = DB::table('pmieducar.servidor_afastamento as a')
                ->join('pmieducar.servidor as s', 's.cod_servidor', '=', 'a.ref_cod_servidor')
                ->leftJoin('cadastro.pessoa as p', 'p.idpes', '=', 's.cod_servidor')
                ->leftJoin('pmieducar.motivo_afastamento as m', 'm.cod_motivo_afastamento', '=', 'a.ref_cod_motivo_afastamento')
                ->where('s.ativo', 1)
                ->orderByDesc('a.data_saida')
                ->limit($limite)
                ->select([
                    'a.id',
                    'p.nome as servidor',
                    's.cod_servidor as servidor_id',
                    'm.nm_motivo as motivo',
                    'a.ref_cod_motivo_afastamento as motivo_id',
                    'a.data_saida',
                    'a.data_retorno',
                    'a.ativo',
                ]);

            if ($escolas !== null && NucleoTabela::existe('pmieducar.servidor_alocacao')) {
                $q->whereExists(function ($sub) use ($escolas): void {
                    $sub->select(DB::raw(1))
                        ->from('pmieducar.servidor_alocacao as al')
                        ->whereColumn('al.ref_cod_servidor', 's.cod_servidor')
                        ->where('al.ativo', 1)
                        ->whereIn('al.ref_cod_escola', $escolas);
                });
            }

            return $q->get()->map(static fn ($r): array => [
                'id' => (int) ($r->id ?? 0),
                'servidor' => (string) ($r->servidor ?? 'Servidor'),
                'servidor_id' => (int) $r->servidor_id,
                'motivo' => (string) ($r->motivo ?? 'Afastamento'),
                'motivo_id' => (int) ($r->motivo_id ?? 0),
                'data_saida' => substr((string) ($r->data_saida ?? ''), 0, 10),
                'data_retorno' => $r->data_retorno ? substr((string) $r->data_retorno, 0, 10) : null,
                'ativo' => (bool) ($r->ativo ?? false),
            ])->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return list<array{id:int,nome:string}>
     */
    public function motivosOpcoes(): array
    {
        if (! NucleoTabela::existe('pmieducar.motivo_afastamento')) {
            return [
                ['id' => 1, 'nome' => 'Licença médica'],
                ['id' => 2, 'nome' => 'Licença maternidade'],
                ['id' => 3, 'nome' => 'Afastamento temporário'],
            ];
        }

        try {
            return DB::table('pmieducar.motivo_afastamento')
                ->where('ativo', 1)
                ->orderBy('nm_motivo')
                ->get(['cod_motivo_afastamento as id', 'nm_motivo as nome'])
                ->map(static fn ($r): array => [
                    'id' => (int) $r->id,
                    'nome' => (string) $r->nome,
                ])
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param  array{servidor_id:int,motivo_id:int,data_saida:string,data_retorno?:string|null}  $dados
     * @return array{ok:bool,id:?int,mensagem:string}
     */
    public function criar(array $dados): array
    {
        try {
            if (! NucleoTabela::existe('pmieducar.servidor_afastamento')) {
                return ['ok' => false, 'id' => null, 'mensagem' => 'Núcleo indisponível.'];
            }

            $servidorId = (int) ($dados['servidor_id'] ?? 0);
            $motivoId = (int) ($dados['motivo_id'] ?? 0);

            if ($servidorId <= 0 || $motivoId <= 0) {
                return ['ok' => false, 'id' => null, 'mensagem' => 'Servidor e motivo são obrigatórios.'];
            }

            $dataSaida = $this->dataOuNulo($dados['data_saida'] ?? null);
            if (! $dataSaida) {
                return ['ok' => false, 'id' => null, 'mensagem' => 'Data de saída inválida.'];
            }

            $escolas = Acesso::escolasDoUsuario();
            if ($escolas !== null && NucleoTabela::existe('pmieducar.servidor_alocacao')) {
                $temAcesso = DB::table('pmieducar.servidor_alocacao')
                    ->where('ref_cod_servidor', $servidorId)
                    ->where('ativo', 1)
                    ->whereIn('ref_cod_escola', $escolas)
                    ->exists();
                if (! $temAcesso) {
                    return ['ok' => false, 'id' => null, 'mensagem' => 'Servidor fora do escopo permitido.'];
                }
            }

            // Validar: só um afastamento ativo sem retorno por vez
            $ativoSemRetorno = DB::table('pmieducar.servidor_afastamento')
                ->where('ref_cod_servidor', $servidorId)
                ->where('ativo', 1)
                ->whereNull('data_retorno')
                ->exists();

            if ($ativoSemRetorno) {
                return ['ok' => false, 'id' => null, 'mensagem' => 'Já existe um afastamento ativo sem retorno para este servidor.'];
            }

            $instituicao = $this->instituicaoId($servidorId);
            $sequencial = $this->proximoSequencial($servidorId);

            $dataRetorno = $this->dataOuNulo($dados['data_retorno'] ?? null);

            $payload = [
                'ref_cod_servidor' => $servidorId,
                'sequencial' => $sequencial,
                'ref_ref_cod_instituicao' => $instituicao,
                'ref_cod_motivo_afastamento' => $motivoId,
                'data_saida' => $dataSaida,
                'data_retorno' => $dataRetorno,
                'ativo' => 1,
            ];

            $id = DB::table('pmieducar.servidor_afastamento')->insertGetId($payload, 'id');

            return ['ok' => true, 'id' => (int) $id, 'mensagem' => 'Afastamento registrado com sucesso.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'id' => null, 'mensagem' => 'Erro ao criar afastamento: '.$e->getMessage()];
        }
    }

    /**
     * Registrar retorno (preenche data_retorno).
     *
     * @param  array{data_retorno:string}  $dados
     * @return array{ok:bool,mensagem:string}
     */
    public function registrarRetorno(int $id, array $dados): array
    {
        try {
            if (! NucleoTabela::existe('pmieducar.servidor_afastamento')) {
                return ['ok' => false, 'mensagem' => 'Núcleo indisponível.'];
            }

            $afastamento = DB::table('pmieducar.servidor_afastamento')->where('id', $id)->first();
            if (! $afastamento) {
                return ['ok' => false, 'mensagem' => 'Afastamento não encontrado.'];
            }

            $escolas = Acesso::escolasDoUsuario();
            if ($escolas !== null && NucleoTabela::existe('pmieducar.servidor_alocacao')) {
                $temAcesso = DB::table('pmieducar.servidor_alocacao')
                    ->where('ref_cod_servidor', (int) $afastamento->ref_cod_servidor)
                    ->where('ativo', 1)
                    ->whereIn('ref_cod_escola', $escolas)
                    ->exists();
                if (! $temAcesso) {
                    return ['ok' => false, 'mensagem' => 'Acesso negado: servidor fora do escopo.'];
                }
            }

            $dataRetorno = $this->dataOuNulo($dados['data_retorno'] ?? null);
            if (! $dataRetorno) {
                return ['ok' => false, 'mensagem' => 'Data de retorno inválida.'];
            }

            DB::table('pmieducar.servidor_afastamento')
                ->where('id', $id)
                ->update(['data_retorno' => $dataRetorno]);

            return ['ok' => true, 'mensagem' => 'Retorno registrado com sucesso.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'mensagem' => 'Erro ao registrar retorno: '.$e->getMessage()];
        }
    }

    /**
     * @return array{ok:bool,mensagem:string}
     */
    public function excluir(int $id): array
    {
        try {
            if (! NucleoTabela::existe('pmieducar.servidor_afastamento')) {
                return ['ok' => false, 'mensagem' => 'Núcleo indisponível.'];
            }

            $afastamento = DB::table('pmieducar.servidor_afastamento')->where('id', $id)->first();
            if (! $afastamento) {
                return ['ok' => false, 'mensagem' => 'Afastamento não encontrado.'];
            }

            $escolas = Acesso::escolasDoUsuario();
            if ($escolas !== null && NucleoTabela::existe('pmieducar.servidor_alocacao')) {
                $temAcesso = DB::table('pmieducar.servidor_alocacao')
                    ->where('ref_cod_servidor', (int) $afastamento->ref_cod_servidor)
                    ->where('ativo', 1)
                    ->whereIn('ref_cod_escola', $escolas)
                    ->exists();
                if (! $temAcesso) {
                    return ['ok' => false, 'mensagem' => 'Acesso negado: servidor fora do escopo.'];
                }
            }

            DB::table('pmieducar.servidor_afastamento')
                ->where('id', $id)
                ->update(['ativo' => 0]);

            return ['ok' => true, 'mensagem' => 'Afastamento removido com sucesso.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'mensagem' => 'Erro ao remover afastamento: '.$e->getMessage()];
        }
    }

    private function instituicaoId(int $servidorId): int
    {
        try {
            if (NucleoTabela::existe('pmieducar.servidor')) {
                $id = DB::table('pmieducar.servidor')->where('cod_servidor', $servidorId)->value('ref_cod_instituicao');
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

    private function proximoSequencial(int $servidorId): int
    {
        try {
            $max = DB::table('pmieducar.servidor_afastamento')
                ->where('ref_cod_servidor', $servidorId)
                ->max('sequencial');

            return $max ? (int) $max + 1 : 1;
        } catch (Throwable) {
            return 1;
        }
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
