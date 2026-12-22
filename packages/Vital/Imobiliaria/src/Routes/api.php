<?php

use Illuminate\Support\Facades\Route;
use Vital\Imobiliaria\Http\Controllers\SiteController;

Route::prefix('api/imobiliaria')->group(function () {
    Route::get('imoveis', [SiteController::class, 'imoveis'])->middleware('throttle:60,1,imobiliaria-catalogo');
    Route::post('leads', [SiteController::class, 'contato'])->middleware('throttle:10,1,imobiliaria-contato');
});
