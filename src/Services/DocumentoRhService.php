<?php

namespace iEducar\Packages\BuritiRhEducacional\Services;

use iEducar\Packages\BuritiRhEducacional\Support\CargaHoraria;
use iEducar\Packages\BuritiRhEducacional\Support\NucleoTabela;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Emissão de documentos oficiais via ExportacaoModulo.
 */
final class DocumentoRhService
{
    /**
     * Emitir documento do servidor.
     *
     * @param  string  $tipo  'vinculo'|'lotacao'|'afastamento'|'ficha'
     */
    public function emitir(int $servidorId, string $tipo, string $formato = 'pdf'): Response|RedirectResponse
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
                'vinculo' => $this->declaracaoVinculo($servidor, $nome, $cpf, $formato),
                'lotacao' => $this->comprovanteLotacao($servidor, $nome, $cpf, $formato),
                'afastamento' => $this->declaracaoAfastamento($servidor, $nome, $cpf, $formato),
                'ficha' => $this->fichaFuncional($servidor, $nome, $cpf, $formato),
                default => response('Tipo de documento inválido.', 400),
            };
        } catch (Throwable $e) {
            return response('Erro ao emitir documento: '.$e->getMessage(), 500);
        }
    }

    private function declaracaoVinculo(object $servidor, string $nome, string $cpf, string $formato): Response|RedirectResponse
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
        );
    }

    private function comprovanteLotacao(object $servidor, string $nome, string $cpf, string $formato): Response|RedirectResponse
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
        );
    }

    private function declaracaoAfastamento(object $servidor, string $nome, string $cpf, string $formato): Response|RedirectResponse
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
        );
    }

    private function fichaFuncional(object $servidor, string $nome, string $cpf, string $formato): Response|RedirectResponse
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
        );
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
