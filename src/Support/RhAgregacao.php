<?php

namespace iEducar\Packages\BuritiRhEducacional\Support;

/**
 * Integra horário / papéis / ACT / eventos como submenus do RH (menu lateral compartilhado).
 */
final class RhAgregacao
{
    public static function ativa(): bool
    {
        return (bool) config('rh.agregar_submodulos', true);
    }

    /**
     * Substitui o menu lateral do submódulo pelo MenuFluxo do RH.
     *
     * @return list<array{nome:string,itens:list<array{rotulo:string,url:string,icone:string,chave:string}>}>
     */
    public static function menuGrupos(): array
    {
        return MenuFluxo::grupos(Acesso::permiteMenu());
    }

    /** @return array{cor:string,destaque:string,clara:string,icone:string,nome:string,descricao:string} */
    public static function identidade(): array
    {
        return Identidade::tokens();
    }

    public static function homeModulo(): string
    {
        return '/rh-educacional';
    }
}
