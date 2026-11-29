<?php

namespace iEducar\Packages\BuritiRhEducacional\Services;

use iEducar\Packages\BuritiRhEducacional\Support\Acesso;
use iEducar\Packages\BuritiRhEducacional\Support\NucleoTabela;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Perfis de acesso (pmieducar.usuario / tipo_usuario) vinculados ao servidor (idpes).
 */
final class PerfisAcessoService
{
    /**
     * @return list<array{id:int,nome:string,nivel:int,descricao:?string}>
     */
    public function tiposDisponiveis(): array
    {
        if (! NucleoTabela::existe('pmieducar.tipo_usuario')) {
            return [];
        }

        try {
            $q = DB::table('pmieducar.tipo_usuario')
                ->where('ativo', 1)
                ->orderBy('nm_tipo')
                ->select(['cod_tipo_usuario as id', 'nm_tipo as nome', 'nivel', 'descricao']);

            if (! Acesso::isAdmin()) {
                $q->where('nivel', '>', 1);
            }

            return $q->get()->map(static fn ($r): array => [
                'id' => (int) $r->id,
                'nome' => (string) $r->nome,
                'nivel' => (int) ($r->nivel ?? 0),
                'descricao' => $r->descricao !== null ? (string) $r->descricao : null,
            ])->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array{
     *   tem_usuario:bool,
     *   usuario_ativo:?bool,
     *   perfil_id:?int,
     *   perfil_nome:?string,
     *   perfil_nivel:?int,
     *   login:?string,
     *   extras:list<array{id:int,perfil_id:int,perfil_nome:string,inicio:?string,fim:?string}>,
     *   historico:list<array{id:int,quando:string,anterior:?string,novo:string,motivo:?string,modo:string,autor:?string}>
     * }
     */
    public function resumoDoServidor(int $codServidor): array
    {
        $vazio = [
            'tem_usuario' => false,
            'usuario_ativo' => null,
            'perfil_id' => null,
            'perfil_nome' => null,
            'perfil_nivel' => null,
            'login' => null,
            'extras' => [],
            'historico' => [],
        ];

        if (! NucleoTabela::existe('pmieducar.usuario')) {
            return $vazio;
        }

        try {
            $u = DB::table('pmieducar.usuario as u')
                ->leftJoin('pmieducar.tipo_usuario as t', 't.cod_tipo_usuario', '=', 'u.ref_cod_tipo_usuario')
                ->leftJoin('portal.funcionario as f', 'f.ref_cod_pessoa_fj', '=', 'u.cod_usuario')
                ->where('u.cod_usuario', $codServidor)
                ->select([
                    'u.cod_usuario',
                    'u.ativo',
                    'u.ref_cod_tipo_usuario',
                    't.nm_tipo',
                    't.nivel',
                    'f.matricula',
                ])
                ->first();

            if ($u === null) {
                return $vazio;
            }

            return [
                'tem_usuario' => true,
                'usuario_ativo' => (bool) ($u->ativo ?? false),
                'perfil_id' => $u->ref_cod_tipo_usuario !== null ? (int) $u->ref_cod_tipo_usuario : null,
                'perfil_nome' => $u->nm_tipo !== null ? (string) $u->nm_tipo : null,
                'perfil_nivel' => $u->nivel !== null ? (int) $u->nivel : null,
                'login' => $u->matricula !== null && (string) $u->matricula !== '' ? (string) $u->matricula : null,
                'extras' => $this->papeisTemporarios($codServidor),
                'historico' => $this->historico($codServidor, 30),
            ];
        } catch (Throwable) {
            return $vazio;
        }
    }

    /**
     * Altera o perfil base permanente do usuário (pmieducar.usuario.ref_cod_tipo_usuario).
     *
     * @return array{ok:bool,mensagem:string}
     */
    public function alterarPerfilBase(int $codUsuario, int $novoPerfilId, ?string $motivo = null): array
    {
        if (! NucleoTabela::existe('pmieducar.usuario') || ! NucleoTabela::existe('pmieducar.tipo_usuario')) {
            return ['ok' => false, 'mensagem' => 'Núcleo de usuários indisponível.'];
        }

        $tipo = DB::table('pmieducar.tipo_usuario')
            ->where('cod_tipo_usuario', $novoPerfilId)
            ->where('ativo', 1)
            ->first(['cod_tipo_usuario', 'nm_tipo', 'nivel']);

        if ($tipo === null) {
            return ['ok' => false, 'mensagem' => 'Perfil de destino inválido ou inativo.'];
        }

        if ((int) ($tipo->nivel ?? 0) === 1 && ! Acesso::isAdmin()) {
            return ['ok' => false, 'mensagem' => 'Somente administrador pode atribuir perfil de nível admin.'];
        }

        $usuario = DB::table('pmieducar.usuario')->where('cod_usuario', $codUsuario)->first();
        if ($usuario === null) {
            return [
                'ok' => false,
                'mensagem' => 'Este servidor ainda não tem usuário de acesso. Crie o login no cadastro de usuários do i-Educar e volte aqui para ajustar o perfil.',
            ];
        }

        $anterior = $usuario->ref_cod_tipo_usuario !== null ? (int) $usuario->ref_cod_tipo_usuario : null;
        if ($anterior === $novoPerfilId) {
            return ['ok' => false, 'mensagem' => 'O perfil selecionado já é o perfil base atual.'];
        }

        try {
            DB::transaction(function () use ($codUsuario, $novoPerfilId, $anterior, $motivo): void {
                $upd = [
                    'ref_cod_tipo_usuario' => $novoPerfilId,
                ];
                $autor = Acesso::usuarioId();
                if ($autor !== null) {
                    $upd['ref_funcionario_cad'] = $autor;
                }

                DB::table('pmieducar.usuario')
                    ->where('cod_usuario', $codUsuario)
                    ->update($upd);

                $this->registrarHistorico($codUsuario, $anterior, $novoPerfilId, $motivo, 'base', $autor);
            });

            $this->limparCachesMenu($codUsuario);

            return [
                'ok' => true,
                'mensagem' => 'Perfil base atualizado para «'.$tipo->nm_tipo.'». Menus e permissões passam a seguir o novo tipo.',
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'mensagem' => 'Falha ao alterar perfil: '.$e->getMessage()];
        }
    }

    /**
     * Concede perfil adicional temporário (pacote papéis), sem mudar o base.
     *
     * @return array{ok:bool,mensagem:string}
     */
    public function concederPapelTemporario(
        int $codUsuario,
        int $perfilExtraId,
        string $inicio,
        string $fim,
        ?string $motivo = null,
        ?int $escolaId = null,
    ): array {
        if (! class_exists(\iEducar\Packages\BuritiPapeisTemporarios\Models\AtribuicaoPapel::class)) {
            return ['ok' => false, 'mensagem' => 'Módulo de papéis temporários não está disponível.'];
        }

        $base = (int) (DB::table('pmieducar.usuario')->where('cod_usuario', $codUsuario)->value('ref_cod_tipo_usuario') ?? 0);
        if ($base <= 0) {
            return ['ok' => false, 'mensagem' => 'Servidor sem usuário/perfil base — crie o acesso antes do papel temporário.'];
        }
        if ($base === $perfilExtraId) {
            return ['ok' => false, 'mensagem' => 'O perfil adicional deve ser diferente do perfil base.'];
        }

        $tipo = DB::table('pmieducar.tipo_usuario')
            ->where('cod_tipo_usuario', $perfilExtraId)
            ->where('ativo', 1)
            ->first();
        if ($tipo === null) {
            return ['ok' => false, 'mensagem' => 'Perfil adicional inválido.'];
        }
        if ((int) ($tipo->nivel ?? 0) === 1 && ! Acesso::isAdmin()) {
            return ['ok' => false, 'mensagem' => 'Somente administrador pode conceder perfil admin temporário.'];
        }

        try {
            $inicioC = Carbon::parse($inicio)->startOfDay();
            $fimC = Carbon::parse($fim)->endOfDay();
            if ($fimC->lte($inicioC)) {
                return ['ok' => false, 'mensagem' => 'A data final precisa ser depois do início.'];
            }

            \iEducar\Packages\BuritiPapeisTemporarios\Models\AtribuicaoPapel::query()->create([
                'cod_usuario' => $codUsuario,
                'ref_cod_tipo_usuario' => $perfilExtraId,
                'ref_cod_escola' => $escolaId,
                'inicio_em' => $inicioC,
                'fim_em' => $fimC,
                'motivo' => $motivo,
                'observacao' => null,
                'ativo' => true,
                'criado_por' => Acesso::usuarioId(),
            ]);

            if (class_exists(\iEducar\Packages\BuritiPapeisTemporarios\Services\PapeisTemporarios::class)) {
                \iEducar\Packages\BuritiPapeisTemporarios\Services\PapeisTemporarios::limparCache($codUsuario);
            }

            $this->registrarHistorico(
                $codUsuario,
                $base,
                $perfilExtraId,
                $motivo,
                'temporario',
                Acesso::usuarioId(),
            );
            $this->limparCachesMenu($codUsuario);

            return [
                'ok' => true,
                'mensagem' => 'Papel temporário «'.$tipo->nm_tipo.'» concedido até '.$fimC->format('d/m/Y').'. O perfil base permanece.',
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'mensagem' => 'Falha ao conceder papel temporário: '.$e->getMessage()];
        }
    }

    /**
     * @return list<array{id:int,perfil_id:int,perfil_nome:string,inicio:?string,fim:?string}>
     */
    private function papeisTemporarios(int $codUsuario): array
    {
        if (! class_exists(\iEducar\Packages\BuritiPapeisTemporarios\Models\AtribuicaoPapel::class)) {
            return [];
        }

        try {
            $agora = Carbon::now();
            $itens = \iEducar\Packages\BuritiPapeisTemporarios\Models\AtribuicaoPapel::query()
                ->where('cod_usuario', $codUsuario)
                ->where('ativo', true)
                ->where('inicio_em', '<=', $agora)
                ->where(function ($q) use ($agora): void {
                    $q->whereNull('fim_em')->orWhere('fim_em', '>=', $agora);
                })
                ->orderByDesc('inicio_em')
                ->limit(20)
                ->get();

            if ($itens->isEmpty()) {
                return [];
            }

            $nomes = DB::table('pmieducar.tipo_usuario')
                ->whereIn('cod_tipo_usuario', $itens->pluck('ref_cod_tipo_usuario')->all())
                ->pluck('nm_tipo', 'cod_tipo_usuario');

            return $itens->map(static function ($a) use ($nomes): array {
                return [
                    'id' => (int) $a->id,
                    'perfil_id' => (int) $a->ref_cod_tipo_usuario,
                    'perfil_nome' => (string) ($nomes[(int) $a->ref_cod_tipo_usuario] ?? 'perfil #'.$a->ref_cod_tipo_usuario),
                    'inicio' => $a->inicio_em?->format('Y-m-d'),
                    'fim' => $a->fim_em?->format('Y-m-d'),
                ];
            })->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return list<array{id:int,quando:string,anterior:?string,novo:string,motivo:?string,modo:string,autor:?string}>
     */
    private function historico(int $codUsuario, int $limite = 30): array
    {
        if (! NucleoTabela::existe('rh_educacional.perfil_historico')) {
            return [];
        }

        try {
            $rows = DB::table('rh_educacional.perfil_historico as h')
                ->leftJoin('pmieducar.tipo_usuario as ta', 'ta.cod_tipo_usuario', '=', 'h.perfil_anterior')
                ->leftJoin('pmieducar.tipo_usuario as tn', 'tn.cod_tipo_usuario', '=', 'h.perfil_novo')
                ->leftJoin('cadastro.pessoa as p', 'p.idpes', '=', 'h.criado_por')
                ->where('h.cod_usuario', $codUsuario)
                ->orderByDesc('h.created_at')
                ->limit($limite)
                ->get([
                    'h.id',
                    'h.created_at',
                    'h.motivo',
                    'h.modo',
                    'ta.nm_tipo as anterior',
                    'tn.nm_tipo as novo',
                    'p.nome as autor',
                ]);

            return $rows->map(static fn ($r): array => [
                'id' => (int) $r->id,
                'quando' => Carbon::parse($r->created_at)->format('d/m/Y H:i'),
                'anterior' => $r->anterior !== null ? (string) $r->anterior : null,
                'novo' => (string) ($r->novo ?? '—'),
                'motivo' => $r->motivo !== null ? (string) $r->motivo : null,
                'modo' => (string) ($r->modo ?? 'base'),
                'autor' => $r->autor !== null ? (string) $r->autor : null,
            ])->all();
        } catch (Throwable) {
            return [];
        }
    }

    private function registrarHistorico(
        int $codUsuario,
        ?int $anterior,
        int $novo,
        ?string $motivo,
        string $modo,
        ?int $autor,
    ): void {
        if (! NucleoTabela::existe('rh_educacional.perfil_historico')) {
            return;
        }

        try {
            DB::table('rh_educacional.perfil_historico')->insert([
                'cod_usuario' => $codUsuario,
                'perfil_anterior' => $anterior,
                'perfil_novo' => $novo,
                'motivo' => $motivo !== null && trim($motivo) !== '' ? trim($motivo) : null,
                'modo' => $modo,
                'criado_por' => $autor,
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            //
        }
    }

    private function limparCachesMenu(int $codUsuario): void
    {
        try {
            if (class_exists(\App\Services\MenuCacheService::class)) {
                app(\App\Services\MenuCacheService::class)->flushAll();
            }
        } catch (Throwable) {
            //
        }

        if (class_exists(\iEducar\Packages\BuritiPapeisTemporarios\Services\PapeisTemporarios::class)) {
            try {
                \iEducar\Packages\BuritiPapeisTemporarios\Services\PapeisTemporarios::limparCache($codUsuario);
            } catch (Throwable) {
                //
            }
        }
    }
}
