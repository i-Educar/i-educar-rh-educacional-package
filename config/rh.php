<?php

return [
    'public' => [
        'aparecer_na_home' => (bool) env('RH_APARECER_NA_HOME', false),
        'titulo' => env('RH_HOME_TITULO', 'RH / Servidores'),
        'ordem' => (int) env('RH_HOME_ORDEM', 20),
        'url' => '/rh-educacional',
    ],

    /*
    | Quando true, horário / papéis / ACT / eventos usam o menu lateral do RH
    | (integração transparente como submenus).
    */
    'agregar_submodulos' => (bool) env('RH_AGREGAR_SUBMODULOS', true),

    'links' => [
        'horario' => '/horario-automatico',
        'papeis' => '/papeis-temporarios',
        'contratacoes' => '/contratacoes-temporarias',
        'eventos' => '/eventos-formacao',
        'turmas_core' => '/intranet/educar_turma_lst.php',
    ],

    'seed_demo_se_vazio' => (bool) env('RH_SEED_DEMO', true),
];
