<?php

namespace iEducar\Packages\BuritiRhEducacional\Support;

final class Identidade
{
    public const COR = '#334155';

    public const DESTAQUE = '#475569';

    public const COR_CLARA = '#e8eef2';

    public const ICONE = 'fa-users';

    public const NOME = 'RH educacional';

    public const DESCRICAO = 'Servidores, lotação, quadro de horários, papéis temporários e contratações';

    /** @return array{cor:string,destaque:string,clara:string,icone:string,nome:string,descricao:string} */
    public static function tokens(): array
    {
        return [
            'cor' => self::COR,
            'destaque' => self::DESTAQUE,
            'clara' => self::COR_CLARA,
            'icone' => self::ICONE,
            'nome' => self::NOME,
            'descricao' => self::DESCRICAO,
        ];
    }
}
