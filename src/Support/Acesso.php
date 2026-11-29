<?php

namespace iEducar\Packages\BuritiRhEducacional\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class Acesso
{
    public static function autenticado(): bool
    {
        return Auth::guard('web')->check() || Auth::check();
    }

    public static function usuario(): mixed
    {
        return Auth::guard('web')->user() ?? Auth::user();
    }

    public static function usuarioId(): ?int
    {
        $u = self::usuario();

        return $u ? (int) ($u->id ?? $u->cod_usuario ?? 0) ?: null : null;
    }

    public static function isAdmin(): bool
    {
        $u = self::usuario();
        if ($u === null) {
            return false;
        }
        if (method_exists($u, 'isAdmin') && $u->isAdmin()) {
            return true;
        }

        return (int) ($u->type ?? $u->nivel ?? 0) === 1
            || (int) ($u->ref_cod_tipo_usuario ?? 0) === 1;
    }

    public static function isInstitucional(): bool
    {
        $u = self::usuario();
        if ($u === null) {
            return false;
        }
        if (method_exists($u, 'isInstitutional') && $u->isInstitutional()) {
            return true;
        }

        return (int) ($u->type ?? 0) === 2;
    }

    /**
     * null = rede inteira (admin/institucional); lista = escolas do usuário escolar.
     *
     * @return list<int>|null
     */
    public static function escolasDoUsuario(): ?array
    {
        $u = self::usuario();
        if ($u === null) {
            return [];
        }
        if (self::isAdmin() || self::isInstitucional()) {
            return null;
        }
        if (method_exists($u, 'isSchooling') && ! $u->isSchooling()) {
            return null;
        }
        if (method_exists($u, 'schools')) {
            return $u->schools()
                ->pluck('cod_escola')
                ->map(static fn ($id): int => (int) $id)
                ->filter(static fn (int $id): bool => $id > 0)
                ->values()
                ->all();
        }

        if (! NucleoTabela::existe('pmieducar.escola_usuario')) {
            return [];
        }

        try {
            $uid = (int) ($u->cod_usuario ?? $u->id ?? 0);

            return DB::table('pmieducar.escola_usuario')
                ->where('ref_cod_usuario', $uid)
                ->pluck('ref_cod_escola')
                ->map(static fn ($id): int => (int) $id)
                ->filter(static fn (int $id): bool => $id > 0)
                ->values()
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    public static function permite(int $processo, string $acao = 'ver'): bool
    {
        $u = self::usuario();
        if ($u === null) {
            return false;
        }
        if (self::isAdmin()) {
            return true;
        }

        // Integrações / ecossistema: só admin (e institucional se gravado na matriz).
        if ($processo === Processos::INTEGRACOES && ! self::isInstitucional()) {
            return false;
        }

        try {
            $menuId = DB::table('menus')->where('process', $processo)->value('id');
            if ($menuId === null) {
                // Sem menu ainda: libera leitura PoC para autenticados (exceto integrações).
                return $acao === 'ver' && $processo !== Processos::INTEGRACOES;
            }

            $tipo = (int) ($u->ref_cod_tipo_usuario ?? 0);
            if ($tipo <= 0) {
                return $acao === 'ver';
            }

            $linha = DB::table('pmieducar.menu_tipo_usuario')
                ->where('menu_id', $menuId)
                ->where('ref_cod_tipo_usuario', $tipo)
                ->first();

            if ($linha === null) {
                return false;
            }

            return match ($acao) {
                'gravar' => (int) $linha->cadastra === 1,
                'excluir' => (int) $linha->exclui === 1,
                default => (int) $linha->visualiza === 1,
            };
        } catch (\Throwable) {
            return $acao === 'ver' && $processo !== Processos::INTEGRACOES;
        }
    }

    /** @return array<string, bool> */
    public static function permiteMenu(): array
    {
        return [
            'painel' => self::permite(Processos::PAINEL),
            'servidores' => self::permite(Processos::CADASTRO_CORE),
            'lotacoes' => self::permite(Processos::LOTACOES),
            'cessoes' => self::permite(Processos::CESSOES),
            'unificacao' => self::permite(Processos::UNIFICACAO) || self::permite(Processos::CADASTRO_CORE),
            'horario' => self::permite(Processos::HORARIO),
            'papeis' => self::permite(Processos::PAPEIS),
            'contratacoes' => self::permite(Processos::CONTRATACOES),
            'eventos' => self::permite(Processos::EVENTOS),
            'integracoes' => self::permite(Processos::INTEGRACOES) && (self::isAdmin() || self::isInstitucional()),
            'auditoria' => self::permite(Processos::AUDITORIA) && self::isAdmin(),
        ];
    }

    public static function exigir(int $processo, string $acao = 'ver'): void
    {
        if (! self::permite($processo, $acao)) {
            abort(403, 'Sem permissão para este recurso do RH.');
        }
    }
}
