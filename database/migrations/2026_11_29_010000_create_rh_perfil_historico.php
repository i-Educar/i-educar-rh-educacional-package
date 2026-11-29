<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS rh_educacional');

        if (! Schema::hasTable('rh_educacional.perfil_historico')) {
            DB::statement("
                CREATE TABLE rh_educacional.perfil_historico (
                    id SERIAL PRIMARY KEY,
                    cod_usuario INTEGER NOT NULL,
                    perfil_anterior INTEGER NULL,
                    perfil_novo INTEGER NOT NULL,
                    motivo VARCHAR(500) NULL,
                    modo VARCHAR(40) NOT NULL DEFAULT 'base',
                    criado_por INTEGER NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT NOW()
                )
            ");
            DB::statement('CREATE INDEX idx_rh_perfil_hist_usuario ON rh_educacional.perfil_historico(cod_usuario)');
            DB::statement('CREATE INDEX idx_rh_perfil_hist_created ON rh_educacional.perfil_historico(created_at DESC)');
        }
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS rh_educacional.perfil_historico CASCADE');
    }
};
