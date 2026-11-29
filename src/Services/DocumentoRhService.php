<?php

namespace iEducar\Packages\BuritiRhEducacional\Services;

use iEducar\Packages\BuritiRhEducacional\Support\CargaHoraria;
use iEducar\Packages\BuritiRhEducacional\Support\NucleoTabela;
use iEducar\Packages\BuritiRhEducacional\Support\Processos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Emissão de documentos oficiais via ExportacaoModulo.
 */
final class DocumentoRhService
{
    /** @return list<string> */
    public function cargosAssinatura(): array
    {
        $cargos = array_values(array_filter(array_map(
            static fn ($v): string => trim((string) $v),
            (array) config('exportacao.institucional.cargos_assinatura', [])
        )));

        return $cargos !== [] ? $cargos : ['Responsável'];
    }

    /**
     * @return list<array{id:int,nome:string,login:?string,perfil:?string,rotulo:string}>
     */
    public function signatariosDisponiveis(): array
    {
        if (! NucleoTabela::existe('pmieducar.usuario')) {
            return [];
        }

        try {
            $menus = DB::table('menus')
                ->whereIn('process', [Processos::DOCUMENTOS, Processos::CADASTRO_CORE])
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->filter(static fn (int $id): bool => $id > 0)
                ->values()
                ->all();

            $q = DB::table('pmieducar.usuario as u')
                ->join('pmieducar.tipo_usuario as t', 't.cod_tipo_usuario', '=', 'u.ref_cod_tipo_usuario')
                ->leftJoin('cadastro.pessoa as p', 'p.idpes', '=', 'u.cod_usuario')
                ->leftJoin('portal.funcionario as f', 'f.ref_cod_pessoa_fj', '=', 'u.cod_usuario')
                ->where('u.ativo', 1)
                ->where('t.ativo', 1)
                ->select([
                    'u.cod_usuario as id',
                    'p.nome',
                    'f.matricula',
                    't.nm_tipo as perfil',
                ])
                ->orderBy('p.nome');

            if ($menus !== []) {
                $q->join('pmieducar.menu_tipo_usuario as mtu', function ($join) use ($menus): void {
                    $join->on('mtu.ref_cod_tipo_usuario', '=', 'u.ref_cod_tipo_usuario')
                        ->whereIn('mtu.menu_id', $menus)
                        ->where('mtu.visualiza', 1);
                });
            }

            return $q->distinct()->get()->map(static function ($r): array {
                $nome = trim((string) ($r->nome ?? 'Servidor'));
                $login = trim((string) ($r->matricula ?? '')) ?: null;
                $perfil = trim((string) ($r->perfil ?? '')) ?: null;
                $rotulo = $nome;
                if ($login !== null) {
                    $rotulo .= ' · '.$login;
                }
                if ($perfil !== null) {
                    $rotulo .= ' · '.$perfil;
                }

                return [
                    'id' => (int) $r->id,
                    'nome' => $nome,
                    'login' => $login,
                    'perfil' => $perfil,
                    'rotulo' => $rotulo,
                ];
            })->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param  array<int,int|string|null>  $selecoes
     * @return list<array{nome:string,cargo:string,user_id:int,login:?string}>
     */
    public function assinaturasSelecionadas(array $selecoes): array
    {
        $cargos = $this->cargosAssinatura();
        $opcoes = [];
        foreach ($this->signatariosDisponiveis() as $row) {
            $opcoes[(int) $row['id']] = $row;
        }

        $out = [];
        foreach ($cargos as $idx => $cargo) {
            $rawId = $selecoes[$idx] ?? null;
            $id = (int) $rawId;
            if ($id <= 0 || ! isset($opcoes[$id])) {
                continue;
            }
            $sel = $opcoes[$id];
            $out[] = [
                'nome' => (string) $sel['nome'],
                'cargo' => $cargo,
                'user_id' => $id,
                'login' => $sel['login'] !== null ? (string) $sel['login'] : null,
            ];
        }

        return $out;
    }

    /**
     * Emitir documento do servidor.
     *
     * @param  string  $tipo  'vinculo'|'lotacao'|'afastamento'|'ficha'
     */
    public function emitir(int $servidorId, string $tipo, string $formato = 'pdf', ?array $assinaturas = null): Response|RedirectResponse
    {
        try {
            if (! NucleoTabela::existe('pmieducar.servidor')) {
                return response('Núcleo indisponível.', 500);
            }

            $servidor = DB::table('pmieducar.servidor as s')
                ->leftJoin('cadastro.pessoa as p', 'p.idpes', '=', 's.cod_servidor')
                ->leftJoin('cadastro.fisica as f', 'f.idpes', '=', 's.cod_servidor')
                ->where('s.cod_servidor', $servidorId)
                ->select(['s.cod_servidor as id', 'p.nome', 'f.cpf', 's.carga_horaria'])
                ->first();

            if (! $servidor) {
                return response('Servidor não encontrado.', 404);
            }

            $nome = (string) ($servidor->nome ?? 'Servidor');
            $cpf = $servidor->cpf ? $this->formatarCpf((string) $servidor->cpf) : '—';

            return match ($tipo) {
                'vinculo' => $this->declaracaoVinculo($servidor, $nome, $cpf, $formato, $assinaturas),
                'lotacao' => $this->comprovanteLotacao($servidor, $nome, $cpf, $formato, $assinaturas),
                'afastamento' => $this->declaracaoAfastamento($servidor, $nome, $cpf, $formato, $assinaturas),
                'ficha' => $this->fichaFuncional($servidor, $nome, $cpf, $formato, $assinaturas),
                default => response('Tipo de documento inválido.', 400),
            };
        } catch (Throwable $e) {
            return response('Erro ao emitir documento: '.$e->getMessage(), 500);
        }
    }

    private function declaracaoVinculo(object $servidor, string $nome, string $cpf, string $formato, ?array $assinaturas = null): Response|RedirectResponse
    {
        $linhas = [
            ['Campo', 'Valor'],
            ['Nome completo', $nome],
            ['CPF', $cpf],
            ['Vínculo', 'Servidor ativo da rede municipal'],
            ['Carga horária', CargaHoraria::semanalRotulo($servidor->carga_horaria ?? null)],
            ['Situação', 'Ativo'],
        ];

        return \iEducar\Packages\BuritiExportacaoUnificada\Support\ExportacaoModulo::download(
            'Declaração de vínculo funcional',
            ['Campo', 'Valor'],
            array_slice($linhas, 1),
            'RH educacional',
            $formato,
            'Documento oficial emitido pela Secretaria Municipal de Educação',
            null,
            'declaracao-vinculo-'.$servidor->id,
            true,
            $assinaturas,
            $this->metaAssinaturaRh((int) $servidor->id, 'vinculo'),
        );
    }

    private function comprovanteLotacao(object $servidor, string $nome, string $cpf, string $formato, ?array $assinaturas = null): Response|RedirectResponse
    {
        $lotacoes = [];
        if (NucleoTabela::existe('pmieducar.servidor_alocacao')) {
            $lotacoes = DB::table('pmieducar.servidor_alocacao as a')
                ->join('pmieducar.escola as e', 'e.cod_escola', '=', 'a.ref_cod_escola')
                ->leftJoin('cadastro.juridica as j', 'j.idpes', '=', 'e.ref_idpes')
                ->where('a.ref_cod_servidor', $servidor->id)
                ->where('a.ativo', 1)
                ->orderByDesc('a.data_admissao')
                ->select(['j.fantasia as escola', 'a.cargo', 'a.data_admissao as inicio'])
                ->get();
        }

        $linhas = [
            ['Nome completo', $nome],
            ['CPF', $cpf],
        ];

        foreach ($lotacoes as $idx => $lot) {
            $n = $idx + 1;
            $linhas[] = ["Lotação #{$n}", (string) ($lot->escola ?? 'Escola')];
            $linhas[] = ['Cargo', (string) ($lot->cargo ?? '—')];
            $linhas[] = ['Desde', substr((string) ($lot->inicio ?? ''), 0, 10)];
        }

        if ($lotacoes->isEmpty()) {
            $linhas[] = ['Lotação', 'Nenhuma lotação ativa registrada'];
        }

        return \iEducar\Packages\BuritiExportacaoUnificada\Support\ExportacaoModulo::download(
            'Comprovante de lotação',
            ['Campo', 'Valor'],
            $linhas,
            'RH educacional',
            $formato,
            'Documento oficial emitido pela Secretaria Municipal de Educação',
            null,
            'comprovante-lotacao-'.$servidor->id,
            true,
            $assinaturas,
            $this->metaAssinaturaRh((int) $servidor->id, 'lotacao'),
        );
    }

    private function declaracaoAfastamento(object $servidor, string $nome, string $cpf, string $formato, ?array $assinaturas = null): Response|RedirectResponse
    {
        $afastamentos = [];
        if (NucleoTabela::existe('pmieducar.servidor_afastamento')) {
            $afastamentos = DB::table('pmieducar.servidor_afastamento as a')
                ->leftJoin('pmieducar.motivo_afastamento as m', 'm.cod_motivo_afastamento', '=', 'a.ref_cod_motivo_afastamento')
                ->where('a.ref_cod_servidor', $servidor->id)
                ->where('a.ativo', 1)
                ->orderByDesc('a.data_saida')
                ->select(['m.nm_motivo as motivo', 'a.data_saida', 'a.data_retorno'])
                ->get();
        }

        $linhas = [
            ['Nome completo', $nome],
            ['CPF', $cpf],
        ];

        foreach ($afastamentos as $idx => $afa) {
            $n = $idx + 1;
            $linhas[] = ["Afastamento #{$n}", (string) ($afa->motivo ?? 'Afastamento')];
            $linhas[] = ['Data de saída', substr((string) ($afa->data_saida ?? ''), 0, 10)];
            $retorno = $afa->data_retorno ? substr((string) $afa->data_retorno, 0, 10) : 'Em andamento';
            $linhas[] = ['Data de retorno', $retorno];
        }

        if ($afastamentos->isEmpty()) {
            $linhas[] = ['Afastamento', 'Nenhum afastamento ativo registrado'];
        }

        return \iEducar\Packages\BuritiExportacaoUnificada\Support\ExportacaoModulo::download(
            'Declaração de afastamento',
            ['Campo', 'Valor'],
            $linhas,
            'RH educacional',
            $formato,
            'Documento oficial emitido pela Secretaria Municipal de Educação',
            null,
            'declaracao-afastamento-'.$servidor->id,
            true,
            $assinaturas,
            $this->metaAssinaturaRh((int) $servidor->id, 'afastamento'),
        );
    }

    private function fichaFuncional(object $servidor, string $nome, string $cpf, string $formato, ?array $assinaturas = null): Response|RedirectResponse
    {
        $linhas = [
            ['Campo', 'Valor'],
            ['ID funcional', (string) $servidor->id],
            ['Nome completo', $nome],
            ['CPF', $cpf],
            ['Carga horária', CargaHoraria::semanalRotulo($servidor->carga_horaria ?? null)],
            ['Situação', 'Ativo'],
        ];

        // Adicionar lotações
        if (NucleoTabela::existe('pmieducar.servidor_alocacao')) {
            $lotacoes = DB::table('pmieducar.servidor_alocacao as a')
                ->join('pmieducar.escola as e', 'e.cod_escola', '=', 'a.ref_cod_escola')
                ->leftJoin('cadastro.juridica as j', 'j.idpes', '=', 'e.ref_idpes')
                ->where('a.ref_cod_servidor', $servidor->id)
                ->orderByDesc('a.data_admissao')
                ->limit(5)
                ->select(['j.fantasia as escola', 'a.cargo', 'a.data_admissao as inicio', 'a.data_saida as fim', 'a.ativo'])
                ->get();

            $linhas[] = ['', ''];
            $linhas[] = ['HISTÓRICO DE LOTAÇÕES', ''];

            foreach ($lotacoes as $lot) {
                $status = $lot->ativo ? 'Ativa' : 'Encerrada';
                $periodo = substr((string) ($lot->inicio ?? ''), 0, 10);
                if ($lot->fim) {
                    $periodo .= ' até '.substr((string) $lot->fim, 0, 10);
                }
                $linhas[] = [(string) ($lot->escola ?? 'Escola'), $periodo.' · '.$status];
            }
        }

        return \iEducar\Packages\BuritiExportacaoUnificada\Support\ExportacaoModulo::download(
            'Ficha funcional resumida',
            ['Campo', 'Valor'],
            array_slice($linhas, 1),
            'RH educacional',
            $formato,
            'Documento oficial emitido pela Secretaria Municipal de Educação',
            null,
            'ficha-funcional-'.$servidor->id,
            true,
            $assinaturas,
            $this->metaAssinaturaRh((int) $servidor->id, 'ficha'),
        );
    }

    /**
     * @return list<array{
     *   id:int,
     *   titulo:string,
     *   status:string,
     *   status_rotulo:string,
     *   tipo:?string,
     *   criado_em:?string,
     *   assinado_em:?string,
     *   url:string,
     *   pode_baixar:bool
     * }>
     */
    public function documentosDoServidor(int $servidorId, int $limite = 20): array
    {
        if ($servidorId <= 0 || ! NucleoTabela::existe('assinatura_digital.pedido')) {
            return [];
        }

        try {
            $rows = DB::table('assinatura_digital.pedido')
                ->where(function ($q) use ($servidorId): void {
                    $q->whereRaw("(meta->>'servidor_id') = ?", [(string) $servidorId])
                        ->orWhereRaw("(meta->>'rh_servidor_id') = ?", [(string) $servidorId]);
                })
                ->orderByDesc('id')
                ->limit($limite)
                ->get([
                    'id',
                    'titulo',
                    'status',
                    'meta',
                    'created_at',
                    'assinado_em',
                ]);
        } catch (Throwable) {
            return [];
        }

        return $rows->map(static function ($r): array {
            $meta = [];
            if (is_string($r->meta ?? null) && $r->meta !== '') {
                $decoded = json_decode($r->meta, true);
                $meta = is_array($decoded) ? $decoded : [];
            } elseif (is_array($r->meta ?? null)) {
                $meta = $r->meta;
            }

            $status = mb_strtolower(trim((string) ($r->status ?? 'aguardando')));
            $podeBaixar = $status === 'assinado';
            $rotulo = match ($status) {
                'assinado' => 'Assinado — disponível',
                'parcial' => 'Em emissão — assinaturas parciais',
                'aguardando', '' => 'Em emissão — aguardando assinaturas',
                default => 'Em emissão — '.$status,
            };

            return [
                'id' => (int) $r->id,
                'titulo' => (string) ($r->titulo ?? 'Documento'),
                'status' => $status !== '' ? $status : 'aguardando',
                'status_rotulo' => $rotulo,
                'tipo' => isset($meta['tipo_documento_rh']) ? (string) $meta['tipo_documento_rh'] : null,
                'criado_em' => $r->created_at ? substr((string) $r->created_at, 0, 19) : null,
                'assinado_em' => $r->assinado_em ? substr((string) $r->assinado_em, 0, 19) : null,
                'url' => url('/assinatura-digital/pedidos/'.(int) $r->id),
                'pode_baixar' => $podeBaixar,
            ];
        })->all();
    }

    /** @return array<string,mixed> */
    private function metaAssinaturaRh(int $servidorId, string $tipo): array
    {
        return [
            'servidor_id' => $servidorId,
            'rh_servidor_id' => $servidorId,
            'tipo_documento_rh' => $tipo,
            'status_documento' => 'Em emissão',
            'origem' => 'rh_educacional',
            'assinar_imediatamente' => false,
        ];
    }

    private function formatarCpf(string $cpf): string
    {
        $limpo = preg_replace('/\D+/', '', $cpf);
        if (strlen($limpo) === 11) {
            return substr($limpo, 0, 3).'.'.substr($limpo, 3, 3).'.'.substr($limpo, 6, 3).'-'.substr($limpo, 9, 2);
        }

        return $limpo;
    }
}
