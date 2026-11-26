<?php

namespace iEducar\Packages\BuritiRhEducacional\Services;

use iEducar\Packages\BuritiRhEducacional\Support\Acesso;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Gerenciamento de anexos em rh_educacional.anexo.
 */
final class AnexoRhService
{
    /**
     * @return list<array{id:int,servidor_id:int,tipo:string,titulo:string,mime:string,tamanho:int,uploaded_at:string,uploaded_by:?int}>
     */
    public function listar(int $servidorId): array
    {
        try {
            if (! $this->tabelaExiste()) {
                return [];
            }

            $rows = DB::table('rh_educacional.anexo')
                ->where('ref_cod_servidor', $servidorId)
                ->orderByDesc('created_at')
                ->get();

            return $rows->map(static fn ($r): array => [
                'id' => (int) $r->id,
                'servidor_id' => (int) $r->ref_cod_servidor,
                'tipo' => (string) $r->tipo,
                'titulo' => (string) $r->titulo,
                'mime' => (string) $r->mime,
                'tamanho' => (int) $r->tamanho,
                'uploaded_at' => (string) $r->created_at,
                'uploaded_by' => $r->uploaded_by ? (int) $r->uploaded_by : null,
            ])->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array{ok:bool,id:?int,mensagem:string}
     */
    public function salvar(int $servidorId, UploadedFile $arquivo, string $tipo, string $titulo): array
    {
        try {
            if (! $this->tabelaExiste()) {
                return ['ok' => false, 'id' => null, 'mensagem' => 'Tabela de anexos não disponível (rode a migration).'];
            }

            // Validar extensão
            $extensao = strtolower($arquivo->getClientOriginalExtension());
            $permitidas = ['pdf', 'jpg', 'jpeg', 'png', 'docx'];
            if (! in_array($extensao, $permitidas, true)) {
                return ['ok' => false, 'id' => null, 'mensagem' => 'Extensão não permitida. Use: '.implode(', ', $permitidas).'.'];
            }

            // Validar tamanho (10MB)
            $tamanhoMb = $arquivo->getSize() / 1024 / 1024;
            if ($tamanhoMb > 10) {
                return ['ok' => false, 'id' => null, 'mensagem' => 'Arquivo muito grande (máx 10MB).'];
            }

            // Salvar no storage
            $nomeArquivo = uniqid('rh_').'.'.$extensao;
            $path = $arquivo->storeAs('rh-educacional', $nomeArquivo);

            $id = DB::table('rh_educacional.anexo')->insertGetId([
                'ref_cod_servidor' => $servidorId,
                'tipo' => $tipo,
                'titulo' => $titulo,
                'path' => $path,
                'mime' => $arquivo->getMimeType(),
                'tamanho' => $arquivo->getSize(),
                'uploaded_by' => Acesso::usuarioId(),
                'created_at' => now(),
            ], 'id');

            return ['ok' => true, 'id' => (int) $id, 'mensagem' => 'Anexo salvo com sucesso.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'id' => null, 'mensagem' => 'Erro ao salvar anexo: '.$e->getMessage()];
        }
    }

    /**
     * @return array{ok:bool,mensagem:string}
     */
    public function excluir(int $id, int $servidorId): array
    {
        try {
            if (! $this->tabelaExiste()) {
                return ['ok' => false, 'mensagem' => 'Tabela de anexos não disponível.'];
            }

            $anexo = DB::table('rh_educacional.anexo')
                ->where('id', $id)
                ->where('ref_cod_servidor', $servidorId)
                ->first();

            if (! $anexo) {
                return ['ok' => false, 'mensagem' => 'Anexo não encontrado.'];
            }

            // Deletar arquivo físico
            if (Storage::exists($anexo->path)) {
                Storage::delete($anexo->path);
            }

            // Deletar registro
            DB::table('rh_educacional.anexo')->where('id', $id)->delete();

            return ['ok' => true, 'mensagem' => 'Anexo excluído com sucesso.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'mensagem' => 'Erro ao excluir anexo: '.$e->getMessage()];
        }
    }

    /**
     * @return array{ok:bool,path:?string,mime:?string,nome:?string,mensagem:string}
     */
    public function obter(int $id, int $servidorId): array
    {
        try {
            if (! $this->tabelaExiste()) {
                return ['ok' => false, 'path' => null, 'mime' => null, 'nome' => null, 'mensagem' => 'Tabela de anexos não disponível.'];
            }

            $anexo = DB::table('rh_educacional.anexo')
                ->where('id', $id)
                ->where('ref_cod_servidor', $servidorId)
                ->first();

            if (! $anexo) {
                return ['ok' => false, 'path' => null, 'mime' => null, 'nome' => null, 'mensagem' => 'Anexo não encontrado.'];
            }

            if (! Storage::exists($anexo->path)) {
                return ['ok' => false, 'path' => null, 'mime' => null, 'nome' => null, 'mensagem' => 'Arquivo físico não encontrado.'];
            }

            return [
                'ok' => true,
                'path' => storage_path('app/'.$anexo->path),
                'mime' => (string) $anexo->mime,
                'nome' => (string) $anexo->titulo,
                'mensagem' => '',
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'path' => null, 'mime' => null, 'nome' => null, 'mensagem' => 'Erro: '.$e->getMessage()];
        }
    }

    private function tabelaExiste(): bool
    {
        try {
            return DB::table('information_schema.tables')
                ->where('table_schema', 'rh_educacional')
                ->where('table_name', 'anexo')
                ->exists();
        } catch (Throwable) {
            return false;
        }
    }
}
