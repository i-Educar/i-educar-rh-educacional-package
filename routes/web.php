<?php

use iEducar\Packages\BuritiRhEducacional\Http\Controllers\AfastamentoController;
use iEducar\Packages\BuritiRhEducacional\Http\Controllers\AnexoController;
use iEducar\Packages\BuritiRhEducacional\Http\Controllers\DocumentoController;
use iEducar\Packages\BuritiRhEducacional\Http\Controllers\LotacaoController;
use iEducar\Packages\BuritiRhEducacional\Http\Controllers\RhController;
use iEducar\Packages\BuritiRhEducacional\Http\Controllers\ServidorController;
use Illuminate\Support\Facades\Route;

Route::prefix('rh-educacional')->name('rh.')->group(function (): void {
    // Painel e módulos gerais
    Route::get('/', [RhController::class, 'painel'])->name('painel');
    Route::get('/integracoes', [RhController::class, 'integracoes'])->name('integracoes');
    Route::get('/auditoria', [RhController::class, 'auditoria'])->name('auditoria');

    // Busca de pessoas e exportações (antes de rotas com {id})
    Route::get('/servidores-pessoas', [RhController::class, 'buscarPessoas'])->name('servidores.pessoas');
    Route::post('/servidores/exportar', [RhController::class, 'exportarServidores'])->name('servidores.exportar');
    Route::post('/lotacoes/exportar', [RhController::class, 'exportarLotacoes'])->name('lotacoes.exportar');

    // Servidores (CRUD completo + perfis de acesso)
    Route::get('/servidores', [ServidorController::class, 'index'])->name('servidores');
    Route::get('/servidores/create', [ServidorController::class, 'create'])->name('servidores.create');
    Route::post('/servidores', [ServidorController::class, 'store'])->name('servidores.store');
    Route::get('/servidores/{id}/perfil', [ServidorController::class, 'perfil'])->whereNumber('id')->name('servidores.perfil');
    Route::post('/servidores/{id}/perfil', [ServidorController::class, 'alterarPerfilBase'])->whereNumber('id')->name('servidores.perfil.base');
    Route::post('/servidores/{id}/perfil/temporario', [ServidorController::class, 'concederPapelTemporario'])->whereNumber('id')->name('servidores.perfil.temporario');
    Route::get('/servidores/{id}', [ServidorController::class, 'show'])->whereNumber('id')->name('servidores.show');
    Route::get('/servidores/{id}/edit', [ServidorController::class, 'edit'])->whereNumber('id')->name('servidores.edit');
    Route::put('/servidores/{id}', [ServidorController::class, 'update'])->whereNumber('id')->name('servidores.update');
    Route::delete('/servidores/{id}', [ServidorController::class, 'destroy'])->whereNumber('id')->name('servidores.destroy');

    // Lotações
    Route::get('/lotacoes', [LotacaoController::class, 'index'])->name('lotacoes');
    Route::get('/docentes', [LotacaoController::class, 'docentes'])->name('docentes');
    Route::post('/lotacoes', [LotacaoController::class, 'store'])->name('lotacoes.store');
    Route::put('/lotacoes/{id}', [LotacaoController::class, 'update'])->whereNumber('id')->name('lotacoes.update');
    Route::post('/lotacoes/{id}/encerrar', [LotacaoController::class, 'encerrar'])->whereNumber('id')->name('lotacoes.encerrar');

    // Afastamentos
    Route::get('/afastamentos', [AfastamentoController::class, 'index'])->name('afastamentos');
    Route::post('/afastamentos', [AfastamentoController::class, 'store'])->name('afastamentos.store');
    Route::put('/afastamentos/{id}', [AfastamentoController::class, 'update'])->name('afastamentos.update');
    Route::delete('/afastamentos/{id}', [AfastamentoController::class, 'destroy'])->name('afastamentos.destroy');

    // Anexos
    Route::post('/servidores/{servidorId}/anexos', [AnexoController::class, 'store'])->name('anexos.store');
    Route::delete('/servidores/{servidorId}/anexos/{id}', [AnexoController::class, 'destroy'])->name('anexos.destroy');
    Route::get('/servidores/{servidorId}/anexos/{id}/download', [AnexoController::class, 'download'])->name('anexos.download');

    // Documentos
    Route::post('/servidores/{servidorId}/documentos', [DocumentoController::class, 'emitir'])->name('documentos.emitir');

    // Cessões (legado - manter)
    Route::get('/cessoes', [RhController::class, 'cessoes'])->name('cessoes');
});
