<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Criar schema rh_educacional se não existir
        DB::statement('CREATE SCHEMA IF NOT EXISTS rh_educacional');

        // Criar tabela de anexos
        if (! Schema::hasTable('rh_educacional.anexo')) {
            DB::statement("
                CREATE TABLE rh_educacional.anexo (
                    id SERIAL PRIMARY KEY,
                    ref_cod_servidor INTEGER NOT NULL,
                    tipo VARCHAR(50) NOT NULL DEFAULT 'documento',
                    titulo VARCHAR(255) NOT NULL,
                    path VARCHAR(500) NOT NULL,
                    mime VARCHAR(100),
                    tamanho INTEGER,
                    ref_afastamento_id INTEGER NULL,
                    uploaded_by INTEGER,
                    created_at TIMESTAMP DEFAULT NOW()
                )
            ");

            // Índices
            DB::statement('CREATE INDEX idx_anexo_servidor ON rh_educacional.anexo(ref_cod_servidor)');
            DB::statement('CREATE INDEX idx_anexo_tipo ON rh_educacional.anexo(tipo)');
        }
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS rh_educacional.anexo CASCADE');
        DB::statement('DROP SCHEMA IF EXISTS rh_educacional CASCADE');
    }
};
