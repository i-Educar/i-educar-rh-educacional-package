<?php

namespace iEducar\Packages\BuritiRhEducacional\Services;

use iEducar\Packages\BuritiRhEducacional\Support\Acesso;
use iEducar\Packages\BuritiRhEducacional\Support\NucleoTabela;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Lista e cadastro de servidores no módulo RH, refletindo no núcleo (pmieducar/cadastro).
 * Não apaga nem sobrescreve as telas educar_servidor_* — grava nas mesmas tabelas.
 */
final class ServidoresService
{
    public const LIMITE_LISTA = 80;

    public const LIMITE_EXPORT_PDF = 100;

    public const LIMITE_EXPORT_TABELA = 2000;

    /**
     * @return list<array{id:int,nome:string,carga:?string,escola:?string,ativo:bool,matricula:?string,cargo:?string}>
     */
    public function listar(int $limite = self::LIMITE_LISTA, ?string $busca = null): array
    {
        if (! NucleoTabela::existe('pmieducar.servidor')) {
            return $this->demo($busca);
        }

        try {
            $escolas = Acesso::escolasDoUsuario();
            $q = DB::table('pmieducar.servidor as s')
                ->where('s.ativo', 1)
                ->orderBy('s.cod_servidor')
                ->limit(max(1, min(5000, $limite)));

            if (NucleoTabela::existe('cadastro.pessoa')) {
                $q->leftJoin('cadastro.pessoa as p', 'p.idpes', '=', 's.cod_servidor')
                    ->addSelect('p.nome as nome');
            } else {
                $q->addSelect(DB::raw('s.cod_servidor::text as nome'));
            }

            $q->addSelect([
                's.cod_servidor as id',
                's.carga_horaria',
            ]);

            if (is_string($busca) && trim($busca) !== '' && NucleoTabela::existe('cadastro.pessoa')) {
                $termo = trim($busca);
                $q->where(function ($w) use ($termo): void {
                    $w->where('p.nome', 'ilike', '%'.$termo.'%');
                    if (ctype_digit($termo)) {
                        $w->orWhere('s.cod_servidor', (int) $termo);
                    }
                });
            }

            if ($escolas !== null) {
                if ($escolas === [] || ! NucleoTabela::existe('pmieducar.servidor_alocacao')) {
                    return [];
                }
                $q->whereExists(function ($sub) use ($escolas): void {
                    $sub->select(DB::raw(1))
                        ->from('pmieducar.servidor_alocacao as a')
                        ->whereColumn('a.ref_cod_servidor', 's.cod_servidor')
                        ->where('a.ativo', 1)
                        ->whereIn('a.ref_cod_escola', $escolas);
                });
            }

            $rows = $q->get();
            $ids = $rows->pluck('id')->map(static fn ($id): int => (int) $id)->all();
            $escolasMap = $this->escolasPorServidores($ids);

            return $rows->map(function ($r) use ($escolasMap): array {
                $id = (int) $r->id;

                return [
                    'id' => $id,
                    'nome' => (string) ($r->nome ?: 'Servidor #'.$id),
                    'carga' => $r->carga_horaria !== null ? (string) $r->carga_horaria : null,
                    'escola' => $escolasMap[$id]['escola'] ?? null,
                    'matricula' => $escolasMap[$id]['matricula'] ?? null,
                    'cargo' => $escolasMap[$id]['cargo'] ?? null,
                    'ativo' => true,
                ];
            })->all();
        } catch (Throwable) {
            return $this->demo($busca);
        }
    }

    /**
     * Busca pessoas físicas para vincular como servidor (padrão semelhante ao núcleo).
     *
     * @return list<array{id:int,nome:string,cpf:?string,ja_servidor:bool}>
     */
    public function buscarPessoas(string $termo, int $limite = 20): array
    {
        $termo = trim($termo);
        if ($termo === '' || ! NucleoTabela::existe('cadastro.pessoa')) {
            return [];
        }

        try {
            $q = DB::table('cadastro.pessoa as p')
                ->leftJoin('cadastro.fisica as f', 'f.idpes', '=', 'p.idpes')
                ->where('p.tipo', 'F')
                ->orderBy('p.nome')
                ->limit(max(1, min(50, $limite)))
                ->select([
                    'p.idpes as id',
                    'p.nome',
                    'f.cpf',
                ]);

            if (ctype_digit(preg_replace('/\D+/', '', $termo) ?? '') && strlen(preg_replace('/\D+/', '', $termo) ?? '') >= 3) {
                $digits = preg_replace('/\D+/', '', $termo) ?? '';
                $q->where(function ($w) use ($termo, $digits): void {
                    $w->where('p.idpes', (int) $digits)
                        ->orWhereRaw("regexp_replace(coalesce(f.cpf::text, ''), '[^0-9]', '', 'g') like ?", [$digits.'%'])
                        ->orWhere('p.nome', 'ilike', '%'.$termo.'%');
                });
            } else {
                $q->where('p.nome', 'ilike', '%'.$termo.'%');
            }

            $idsServidor = [];
            if (NucleoTabela::existe('pmieducar.servidor')) {
                $idsServidor = DB::table('pmieducar.servidor')
                    ->where('ativo', 1)
                    ->pluck('cod_servidor')
                    ->map(static fn ($id): int => (int) $id)
                    ->all();
                $idsServidor = array_fill_keys($idsServidor, true);
            }

            return $q->get()->map(static function ($r) use ($idsServidor): array {
                $id = (int) $r->id;
                $cpf = $r->cpf !== null ? preg_replace('/\D+/', '', (string) $r->cpf) : null;

                return [
                    'id' => $id,
                    'nome' => (string) $r->nome,
                    'cpf' => $cpf !== null && $cpf !== '' ? $cpf : null,
                    'ja_servidor' => isset($idsServidor[$id]),
                ];
            })->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param  array{
     *   idpes?:int|null,
     *   nome?:string,
     *   cpf?:string|null,
     *   data_nasc?:string|null,
     *   sexo?:string|null,
     *   carga?:float|null,
     *   escola_id?:int|null,
     *   matricula?:string|null,
     *   data_admissao?:string|null,
     *   tipo_contrato?:string|null,
     *   cargo?:string|null,
     *   area?:string|null,
     *   turno?:string|null,
     *   centro_custo?:string|null,
     *   tipo_atividade?:string|null,
     *   fonte_recurso?:string|null,
     *   observacao?:string|null
     * }  $dados
     * @return array{ok:bool,id:?int,mensagem:string}
     */
    public function cadastrarCompleto(array $dados): array
    {
        $idpes = isset($dados['idpes']) ? (int) $dados['idpes'] : null;
        $nome = trim((string) ($dados['nome'] ?? ''));
        $carga = isset($dados['carga']) && $dados['carga'] !== null && $dados['carga'] !== ''
            ? (float) $dados['carga']
            : 40.0;
        $escolaId = isset($dados['escola_id']) && $dados['escola_id'] !== null && $dados['escola_id'] !== ''
            ? (int) $dados['escola_id']
            : null;

        if ($idpes === null && $nome === '') {
            return ['ok' => false, 'id' => null, 'mensagem' => 'Busque uma pessoa ou informe o nome para criar o servidor.'];
        }
        if (! NucleoTabela::existe('pmieducar.servidor') || ! NucleoTabela::existe('cadastro.pessoa')) {
            return ['ok' => false, 'id' => null, 'mensagem' => 'Núcleo pmieducar/cadastro indisponível.'];
        }

        $escolas = Acesso::escolasDoUsuario();
        if ($escolas !== null) {
            if ($escolaId === null || ! in_array($escolaId, $escolas, true)) {
                return ['ok' => false, 'id' => null, 'mensagem' => 'Selecione uma escola do seu vínculo para a lotação inicial.'];
            }
        }

        $cpf = isset($dados['cpf']) ? preg_replace('/\D+/', '', (string) $dados['cpf']) : null;
        $sexo = strtoupper(substr(trim((string) ($dados['sexo'] ?? '')), 0, 1));
        if ($sexo !== '' && ! in_array($sexo, ['M', 'F'], true)) {
            $sexo = '';
        }
        $dataNasc = $this->dataOuNulo($dados['data_nasc'] ?? null);
        $dataAdmissao = $this->dataOuNulo($dados['data_admissao'] ?? null) ?? now()->toDateString();

        try {
            return DB::transaction(function () use ($dados, $idpes, $nome, $carga, $escolaId, $cpf, $sexo, $dataNasc, $dataAdmissao): array {
                if ($idpes) {
                    $pessoa = DB::table('cadastro.pessoa')->where('idpes', $idpes)->first();
                    if (! $pessoa) {
                        return ['ok' => false, 'id' => null, 'mensagem' => 'Pessoa selecionada não encontrada.'];
                    }
                    $nome = (string) ($pessoa->nome ?: $nome);
                    if (DB::table('pmieducar.servidor')->where('cod_servidor', $idpes)->where('ativo', 1)->exists()) {
                        return ['ok' => false, 'id' => $idpes, 'mensagem' => "A pessoa «{$nome}» já é servidor ativo (#{$idpes})."];
                    }
                } else {
                    $idpes = (int) DB::table('cadastro.pessoa')->insertGetId([
                        'nome' => $nome,
                        'data_cad' => now(),
                        'tipo' => 'F',
                        'situacao' => 'P',
                        'origem_gravacao' => 'M',
                        'operacao' => 'I',
                    ], 'idpes');

                    if (NucleoTabela::existe('cadastro.fisica')) {
                        $fisica = [
                            'idpes' => $idpes,
                            'data_cad' => now(),
                            'origem_gravacao' => 'M',
                            'operacao' => 'I',
                            'ativo' => 1,
                            'zona_localizacao_censo' => 1,
                        ];
                        if ($dataNasc) {
                            $fisica['data_nasc'] = $dataNasc;
                        }
                        if ($sexo !== '') {
                            $fisica['sexo'] = $sexo;
                        }
                        if ($cpf) {
                            $fisica['cpf'] = $cpf;
                        }
                        try {
                            DB::table('cadastro.fisica')->insert($fisica);
                        } catch (Throwable) {
                            // schema mínimo: tenta sem campos opcionais
                            try {
                                DB::table('cadastro.fisica')->insert([
                                    'idpes' => $idpes,
                                    'data_cad' => now(),
                                    'origem_gravacao' => 'M',
                                    'operacao' => 'I',
                                    'ativo' => 1,
                                ]);
                            } catch (Throwable) {
                                // física opcional em bases divergentes
                            }
                        }
                    }
                }

                $instituicao = $this->instituicaoId($escolaId);
                $payload = [
                    'cod_servidor' => $idpes,
                    'carga_horaria' => $carga,
                    'data_cadastro' => now(),
                    'ativo' => 1,
                    'ref_cod_instituicao' => $instituicao,
                    'ref_cod_funcionario_cad' => Acesso::usuarioId() ?? 1,
                ];

                try {
                    DB::table('pmieducar.servidor')->insert($payload);
                } catch (Throwable) {
                    unset($payload['ref_cod_funcionario_cad']);
                    try {
                        DB::table('pmieducar.servidor')->insert($payload);
                    } catch (Throwable) {
                        unset($payload['ref_cod_instituicao']);
                        DB::table('pmieducar.servidor')->insert($payload);
                    }
                }

                if ($escolaId && NucleoTabela::existe('pmieducar.servidor_alocacao')) {
                    $aloc = [
                        'ref_cod_servidor' => $idpes,
                        'ref_cod_escola' => $escolaId,
                        'ref_ref_cod_instituicao' => $instituicao,
                        'data_admissao' => $dataAdmissao,
                        'carga_horaria' => $carga,
                        'ativo' => 1,
                        'data_cadastro' => now(),
                    ];
                    foreach ([
                        'matricula' => $dados['matricula'] ?? null,
                        'cargo' => $dados['cargo'] ?? null,
                        'funcao' => $dados['cargo'] ?? null,
                        'area' => $dados['area'] ?? null,
                        'turno' => $dados['turno'] ?? null,
                        'centro_custo' => $dados['centro_custo'] ?? null,
                        'tipo_atividade' => $dados['tipo_atividade'] ?? null,
                        'fonte_recurso' => $dados['fonte_recurso'] ?? null,
                        'tipo_contrato' => $dados['tipo_contrato'] ?? null,
                        'observacao' => $dados['observacao'] ?? null,
                    ] as $col => $val) {
                        if ($val === null || $val === '') {
                            continue;
                        }
                        // só tenta colunas que possam existir — falha total é tratada abaixo
                        $aloc[$col] = is_string($val) ? trim($val) : $val;
                    }
                    try {
                        DB::table('pmieducar.servidor_alocacao')->insert($aloc);
                    } catch (Throwable) {
                        $basico = [
                            'ref_cod_servidor' => $idpes,
                            'ref_cod_escola' => $escolaId,
                            'ref_ref_cod_instituicao' => $instituicao,
                            'data_admissao' => $dataAdmissao,
                            'carga_horaria' => $carga,
                            'ativo' => 1,
                            'data_cadastro' => now(),
                        ];
                        try {
                            DB::table('pmieducar.servidor_alocacao')->insert($basico);
                        } catch (Throwable) {
                            // alocação opcional se schema divergir
                        }
                    }
                }

                return [
                    'ok' => true,
                    'id' => $idpes,
                    'mensagem' => "Servidor «{$nome}» cadastrado no núcleo (#{$idpes}).",
                ];
            });
        } catch (Throwable $e) {
            return ['ok' => false, 'id' => null, 'mensagem' => 'Falha ao gravar no núcleo: '.$e->getMessage()];
        }
    }

    /**
     * Detalhar servidor com dados completos + lotações + afastamentos.
     *
     * @return array{ok:bool,servidor:?array,mensagem:string}
     */
    public function detalhar(int $id): array
    {
        try {
            if (! NucleoTabela::existe('pmieducar.servidor')) {
                return ['ok' => false, 'servidor' => null, 'mensagem' => 'Núcleo indisponível.'];
            }

            $servidor = DB::table('pmieducar.servidor as s')
                ->leftJoin('cadastro.pessoa as p', 'p.idpes', '=', 's.cod_servidor')
                ->leftJoin('cadastro.fisica as f', 'f.idpes', '=', 's.cod_servidor')
                ->where('s.cod_servidor', $id)
                ->select([
                    's.cod_servidor as id',
                    'p.nome',
                    'f.cpf',
                    'f.sexo',
                    'f.data_nasc',
                    's.carga_horaria',
                    's.ativo',
                    's.data_cadastro',
                ])
                ->first();

            if (! $servidor) {
                return ['ok' => false, 'servidor' => null, 'mensagem' => 'Servidor não encontrado.'];
            }

            $escolas = Acesso::escolasDoUsuario();
            if ($escolas !== null && NucleoTabela::existe('pmieducar.servidor_alocacao')) {
                $temAcesso = DB::table('pmieducar.servidor_alocacao')
                    ->where('ref_cod_servidor', $id)
                    ->where('ativo', 1)
                    ->whereIn('ref_cod_escola', $escolas)
                    ->exists();
                if (! $temAcesso) {
                    return ['ok' => false, 'servidor' => null, 'mensagem' => 'Acesso negado: servidor fora do escopo.'];
                }
            }

            $lotacoes = $this->lotacoesDoServidor($id);
            $afastamentos = $this->afastamentosDoServidor($id);

            return [
                'ok' => true,
                'servidor' => [
                    'id' => (int) $servidor->id,
                    'nome' => (string) ($servidor->nome ?? ''),
                    'cpf' => $servidor->cpf ? preg_replace('/\D+/', '', (string) $servidor->cpf) : null,
                    'sexo' => $servidor->sexo ?? null,
                    'data_nasc' => $servidor->data_nasc ?? null,
                    'carga_horaria' => $servidor->carga_horaria ?? null,
                    'ativo' => (bool) ($servidor->ativo ?? false),
                    'data_cadastro' => $servidor->data_cadastro ?? null,
                    'lotacoes' => $lotacoes,
                    'afastamentos' => $afastamentos,
                ],
                'mensagem' => '',
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'servidor' => null, 'mensagem' => 'Erro: '.$e->getMessage()];
        }
    }

    /**
     * Atualizar dados do servidor.
     *
     * @param  array{carga?:float,nome?:string,cpf?:string,sexo?:string,data_nasc?:string}  $dados
     * @return array{ok:bool,mensagem:string}
     */
    public function atualizar(int $id, array $dados): array
    {
        try {
            if (! NucleoTabela::existe('pmieducar.servidor')) {
                return ['ok' => false, 'mensagem' => 'Núcleo indisponível.'];
            }

            $servidor = DB::table('pmieducar.servidor')->where('cod_servidor', $id)->first();
            if (! $servidor) {
                return ['ok' => false, 'mensagem' => 'Servidor não encontrado.'];
            }

            $escolas = Acesso::escolasDoUsuario();
            if ($escolas !== null && NucleoTabela::existe('pmieducar.servidor_alocacao')) {
                $temAcesso = DB::table('pmieducar.servidor_alocacao')
                    ->where('ref_cod_servidor', $id)
                    ->where('ativo', 1)
                    ->whereIn('ref_cod_escola', $escolas)
                    ->exists();
                if (! $temAcesso) {
                    return ['ok' => false, 'mensagem' => 'Acesso negado: servidor fora do escopo.'];
                }
            }

            return DB::transaction(function () use ($id, $dados): array {
                $atualizacoes = [];

                if (isset($dados['carga']) && $dados['carga'] !== null) {
                    $atualizacoes['carga_horaria'] = (float) $dados['carga'];
                }

                if ($atualizacoes !== []) {
                    DB::table('pmieducar.servidor')
                        ->where('cod_servidor', $id)
                        ->update($atualizacoes);
                }

                // Atualizar pessoa se fornecido
                if (NucleoTabela::existe('cadastro.pessoa')) {
                    $pessoaUpd = [];
                    if (isset($dados['nome']) && trim((string) $dados['nome']) !== '') {
                        $pessoaUpd['nome'] = trim((string) $dados['nome']);
                    }
                    if ($pessoaUpd !== []) {
                        DB::table('cadastro.pessoa')->where('idpes', $id)->update($pessoaUpd);
                    }
                }

                // Atualizar física se fornecido
                if (NucleoTabela::existe('cadastro.fisica')) {
                    $fisicaUpd = [];
                    if (isset($dados['cpf'])) {
                        $cpf = preg_replace('/\D+/', '', (string) $dados['cpf']);
                        if ($cpf !== '') {
                            $fisicaUpd['cpf'] = $cpf;
                        }
                    }
                    if (isset($dados['sexo']) && in_array(strtoupper((string) $dados['sexo']), ['M', 'F'], true)) {
                        $fisicaUpd['sexo'] = strtoupper((string) $dados['sexo']);
                    }
                    if (isset($dados['data_nasc'])) {
                        $dataNasc = $this->dataOuNulo($dados['data_nasc']);
                        if ($dataNasc) {
                            $fisicaUpd['data_nasc'] = $dataNasc;
                        }
                    }
                    if ($fisicaUpd !== []) {
                        DB::table('cadastro.fisica')->where('idpes', $id)->update($fisicaUpd);
                    }
                }

                return ['ok' => true, 'mensagem' => 'Servidor atualizado com sucesso.'];
            });
        } catch (Throwable $e) {
            return ['ok' => false, 'mensagem' => 'Erro ao atualizar: '.$e->getMessage()];
        }
    }

    /**
     * Desativar servidor (soft delete: ativo=0).
     *
     * @return array{ok:bool,mensagem:string}
     */
    public function desativar(int $id): array
    {
        try {
            if (! NucleoTabela::existe('pmieducar.servidor')) {
                return ['ok' => false, 'mensagem' => 'Núcleo indisponível.'];
            }

            $servidor = DB::table('pmieducar.servidor')->where('cod_servidor', $id)->first();
            if (! $servidor) {
                return ['ok' => false, 'mensagem' => 'Servidor não encontrado.'];
            }

            $escolas = Acesso::escolasDoUsuario();
            if ($escolas !== null && NucleoTabela::existe('pmieducar.servidor_alocacao')) {
                $temAcesso = DB::table('pmieducar.servidor_alocacao')
                    ->where('ref_cod_servidor', $id)
                    ->where('ativo', 1)
                    ->whereIn('ref_cod_escola', $escolas)
                    ->exists();
                if (! $temAcesso) {
                    return ['ok' => false, 'mensagem' => 'Acesso negado: servidor fora do escopo.'];
                }
            }

            DB::table('pmieducar.servidor')
                ->where('cod_servidor', $id)
                ->update([
                    'ativo' => 0,
                    'data_exclusao' => now(),
                ]);

            return ['ok' => true, 'mensagem' => 'Servidor desativado com sucesso.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'mensagem' => 'Erro ao desativar: '.$e->getMessage()];
        }
    }

    /**
     * @return list<array{id:int,escola:string,cargo:?string,matricula:?string,inicio:string,fim:?string,carga:?float,ativo:bool}>
     */
    private function lotacoesDoServidor(int $servidorId): array
    {
        if (! NucleoTabela::existe('pmieducar.servidor_alocacao')) {
            return [];
        }

        try {
            $rows = DB::table('pmieducar.servidor_alocacao as a')
                ->join('pmieducar.escola as e', 'e.cod_escola', '=', 'a.ref_cod_escola')
                ->leftJoin('cadastro.juridica as j', 'j.idpes', '=', 'e.ref_idpes')
                ->where('a.ref_cod_servidor', $servidorId)
                ->orderByDesc('a.data_admissao')
                ->select([
                    'a.cod_servidor_alocacao as id',
                    'j.fantasia as escola',
                    'a.cargo',
                    'a.matricula',
                    'a.data_admissao as inicio',
                    'a.data_saida as fim',
                    'a.carga_horaria as carga',
                    'a.ativo',
                ])
                ->get();

            return $rows->map(static fn ($r): array => [
                'id' => (int) $r->id,
                'escola' => (string) ($r->escola ?? 'Escola'),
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
     * @return list<array{id:int,motivo:string,data_saida:string,data_retorno:?string,ativo:bool}>
     */
    private function afastamentosDoServidor(int $servidorId): array
    {
        if (! NucleoTabela::existe('pmieducar.servidor_afastamento')) {
            return [];
        }

        try {
            $rows = DB::table('pmieducar.servidor_afastamento as a')
                ->leftJoin('pmieducar.motivo_afastamento as m', 'm.cod_motivo_afastamento', '=', 'a.ref_cod_motivo_afastamento')
                ->where('a.ref_cod_servidor', $servidorId)
                ->orderByDesc('a.data_saida')
                ->select([
                    'a.id',
                    'm.nm_motivo as motivo',
                    'a.data_saida',
                    'a.data_retorno',
                    'a.ativo',
                ])
                ->get();

            return $rows->map(static fn ($r): array => [
                'id' => (int) ($r->id ?? 0),
                'motivo' => (string) ($r->motivo ?? 'Afastamento'),
                'data_saida' => substr((string) ($r->data_saida ?? ''), 0, 10),
                'data_retorno' => $r->data_retorno ? substr((string) $r->data_retorno, 0, 10) : null,
                'ativo' => (bool) ($r->ativo ?? false),
            ])->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Compatível com o formulário antigo (nome + carga + escola).
     *
     * @return array{ok:bool,id:?int,mensagem:string}
     */
    public function cadastrar(string $nome, ?float $carga = null, ?int $escolaId = null): array
    {
        return $this->cadastrarCompleto([
            'nome' => $nome,
            'carga' => $carga,
            'escola_id' => $escolaId,
        ]);
    }

    /**
     * @return list<array{cod:int,nome:string}>
     */
    public function escolasOpcoes(): array
    {
        if (! NucleoTabela::existe('pmieducar.escola') || ! NucleoTabela::existe('cadastro.juridica')) {
            return [
                ['cod' => 1, 'nome' => 'EMEF Centro'],
                ['cod' => 2, 'nome' => 'EMEF Norte'],
            ];
        }

        try {
            $q = DB::table('pmieducar.escola as e')
                ->join('cadastro.juridica as j', 'j.idpes', '=', 'e.ref_idpes')
                ->where('e.ativo', 1)
                ->orderBy('j.fantasia')
                ->limit(200)
                ->select(['e.cod_escola as cod', 'j.fantasia as nome']);

            $escopo = Acesso::escolasDoUsuario();
            if ($escopo !== null) {
                if ($escopo === []) {
                    return [];
                }
                $q->whereIn('e.cod_escola', $escopo);
            }

            return $q->get()->map(static fn ($r): array => [
                'cod' => (int) $r->cod,
                'nome' => (string) ($r->nome ?: 'Escola #'.$r->cod),
            ])->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, array{escola:?string,matricula:?string,cargo:?string}>
     */
    private function escolasPorServidores(array $ids): array
    {
        if ($ids === [] || ! NucleoTabela::existe('pmieducar.servidor_alocacao')) {
            return [];
        }

        try {
            $rows = DB::table('pmieducar.servidor_alocacao as a')
                ->join('pmieducar.escola as e', 'e.cod_escola', '=', 'a.ref_cod_escola')
                ->leftJoin('cadastro.juridica as j', 'j.idpes', '=', 'e.ref_idpes')
                ->whereIn('a.ref_cod_servidor', $ids)
                ->where('a.ativo', 1)
                ->orderByDesc('a.data_admissao')
                ->select([
                    'a.ref_cod_servidor as sid',
                    'j.fantasia as escola',
                    'a.matricula',
                    'a.cargo',
                ])
                ->get();

            $map = [];
            foreach ($rows as $r) {
                $sid = (int) $r->sid;
                if (isset($map[$sid])) {
                    continue;
                }
                $map[$sid] = [
                    'escola' => $r->escola ? (string) $r->escola : null,
                    'matricula' => isset($r->matricula) && $r->matricula !== null ? (string) $r->matricula : null,
                    'cargo' => isset($r->cargo) && $r->cargo !== null ? (string) $r->cargo : null,
                ];
            }

            return $map;
        } catch (Throwable) {
            // schema sem matricula/cargo na alocação
            try {
                $rows = DB::table('pmieducar.servidor_alocacao as a')
                    ->join('pmieducar.escola as e', 'e.cod_escola', '=', 'a.ref_cod_escola')
                    ->leftJoin('cadastro.juridica as j', 'j.idpes', '=', 'e.ref_idpes')
                    ->whereIn('a.ref_cod_servidor', $ids)
                    ->where('a.ativo', 1)
                    ->orderByDesc('a.data_admissao')
                    ->select(['a.ref_cod_servidor as sid', 'j.fantasia as escola'])
                    ->get();
                $map = [];
                foreach ($rows as $r) {
                    $sid = (int) $r->sid;
                    if (isset($map[$sid])) {
                        continue;
                    }
                    $map[$sid] = [
                        'escola' => $r->escola ? (string) $r->escola : null,
                        'matricula' => null,
                        'cargo' => null,
                    ];
                }

                return $map;
            } catch (Throwable) {
                return [];
            }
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

    /**
     * @return list<array{id:int,nome:string,carga:?string,escola:?string,ativo:bool,matricula:?string,cargo:?string}>
     */
    private function demo(?string $busca): array
    {
        $lista = [
            ['id' => 9001, 'nome' => 'Ana Paula Ferreira', 'carga' => '40', 'escola' => 'EMEF Centro', 'ativo' => true, 'matricula' => '1001', 'cargo' => 'Professor'],
            ['id' => 9002, 'nome' => 'Carlos Mendes', 'carga' => '40', 'escola' => 'EMEF Norte', 'ativo' => true, 'matricula' => '1002', 'cargo' => 'Diretor'],
            ['id' => 9003, 'nome' => 'Juliana Rocha', 'carga' => '20', 'escola' => 'EMEF Sul', 'ativo' => true, 'matricula' => '1003', 'cargo' => 'Professor'],
        ];
        if ($busca === null || trim($busca) === '') {
            return $lista;
        }
        $b = mb_strtolower(trim($busca));

        return array_values(array_filter($lista, static fn ($r) => str_contains(mb_strtolower($r['nome']), $b)));
    }
}
