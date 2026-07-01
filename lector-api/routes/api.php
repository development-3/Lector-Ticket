<?php

use App\Http\Controllers\Api\ComprobanteOcrController;
use Illuminate\Support\Facades\Route;

Route::prefix('comprobantes/ocr')->group(function (): void {
    Route::post('/', [ComprobanteOcrController::class, 'analizar']);
    Route::post('/confirmar', [ComprobanteOcrController::class, 'confirmar']);
    Route::get('/{comprobanteOcr}', [ComprobanteOcrController::class, 'mostrar']);
});
