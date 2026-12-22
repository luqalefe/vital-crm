<?php

use Illuminate\Support\Facades\Route;
use Vital\Imobiliaria\Http\Controllers\ImovelController;
use Vital\Imobiliaria\Http\Controllers\InteresseController;
use Vital\Imobiliaria\Http\Controllers\PropostaController;
use Vital\Imobiliaria\Http\Controllers\VisitaController;

Route::middleware(['web', 'admin_locale', 'user'])->prefix(config('app.admin_path'))->name('admin.imobiliaria.')->group(function () {
    Route::controller(ImovelController::class)->prefix('imoveis')->name('imoveis.')->group(function () {
        Route::get('', 'index')->name('index');
        Route::get('create', 'create')->name('create');
        Route::post('create', 'store')->name('store');
        Route::get('view/{id}', 'view')->name('view');
        Route::get('edit/{id}', 'edit')->name('edit');
        Route::put('edit/{id}', 'update')->name('update');
        Route::delete('{id}', 'destroy')->name('delete');
    });

    Route::put('leads/{leadId}/interesse', [InteresseController::class, 'update'])->name('interesses.update');

    Route::controller(VisitaController::class)->name('visitas.')->group(function () {
        Route::get('visitas', 'index')->name('index');
        Route::post('leads/{leadId}/visitas', 'store')->name('store');
        Route::put('visitas/{id}/realizar', 'realizar')->name('realizar');
        Route::put('visitas/{id}/cancelar', 'cancelar')->name('cancelar');
    });

    Route::controller(PropostaController::class)->name('propostas.')->group(function () {
        Route::get('propostas', 'index')->name('index');
        Route::post('leads/{leadId}/propostas', 'store')->name('store');
        Route::put('propostas/{id}/aceitar', 'aceitar')->name('aceitar');
        Route::put('propostas/{id}/recusar', 'recusar')->name('recusar');
    });
});
