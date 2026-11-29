<?php

namespace iEducar\Packages\BuritiRhEducacional\Support;

final class Processos
{
    public const int RAIZ = 883000;

    public const int PAINEL = 883001;

    public const int LOTACOES = 883002;

    public const int CESSOES = 883003;

    public const int CADASTRO_CORE = 883004;

    public const int HORARIO = 883005;

    public const int CONTRATACOES = 883006;

    public const int EVENTOS = 883007;

    public const int INTEGRACOES = 883008;

    public const int AUDITORIA = 883009;

    public const int UNIFICACAO = 883010;

    public const int AFASTAMENTOS = 883011;

    public const int DOCUMENTOS = 883012;

    public const int PAPEIS = 883013;

    /** @return list<int> */
    public static function todos(): array
    {
        return [
            self::RAIZ,
            self::PAINEL,
            self::LOTACOES,
            self::CESSOES,
            self::CADASTRO_CORE,
            self::HORARIO,
            self::CONTRATACOES,
            self::EVENTOS,
            self::INTEGRACOES,
            self::AUDITORIA,
            self::UNIFICACAO,
            self::AFASTAMENTOS,
            self::DOCUMENTOS,
            self::PAPEIS,
        ];
    }

    /** @return array<int, string> */
    public static function titulos(): array
    {
        return [
            self::RAIZ => 'RH educacional',
            self::PAINEL => 'Painel RH',
            self::LOTACOES => 'Lotações',
            self::CESSOES => 'Cessões e substituições',
            self::CADASTRO_CORE => 'Cadastro (núcleo i-Educar)',
            self::HORARIO => 'Quadro de horários',
            self::CONTRATACOES => 'Contratações temporárias',
            self::EVENTOS => 'Eventos e formação',
            self::INTEGRACOES => 'Integrações educacionais',
            self::AUDITORIA => 'Histórico no núcleo',
            self::UNIFICACAO => 'Unificação de pessoas',
            self::AFASTAMENTOS => 'Afastamentos e licenças',
            self::DOCUMENTOS => 'Documentos e declarações',
            self::PAPEIS => 'Papéis temporários',
        ];
    }
}
