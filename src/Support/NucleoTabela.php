<?php

namespace iEducar\Packages\BuritiRhEducacional\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Detecção de tabelas do núcleo PostgreSQL (schema.tabela).
 * Schema::hasTable('pmieducar.x') NÃO funciona no Laravel — trata o ponto como nome.
 */
final class NucleoTabela
{
    /** @var array<string, bool> */
    private static array $cache = [];

    public static function existe(string $schemaTabela): bool
    {
        if (array_key_exists($schemaTabela, self::$cache)) {
            return self::$cache[$schemaTabela];
        }

        if (! str_contains($schemaTabela, '.')) {
            return self::$cache[$schemaTabela] = Schema::hasTable($schemaTabela);
        }

        try {
            $row = DB::selectOne('select to_regclass(?) as reg', [$schemaTabela]);
            $ok = $row !== null && ($row->reg ?? null) !== null;

            return self::$cache[$schemaTabela] = $ok;
        } catch (\Throwable) {
            [$schema, $tabela] = explode('.', $schemaTabela, 2);
            try {
                $n = (int) DB::table('information_schema.tables')
                    ->where('table_schema', $schema)
                    ->where('table_name', $tabela)
                    ->count();

                return self::$cache[$schemaTabela] = $n > 0;
            } catch (\Throwable) {
                return self::$cache[$schemaTabela] = false;
            }
        }
    }
}
