<?php

use App\Http\Controllers\ConverterController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ConverterController::class, 'index'])->name('home');
Route::get('/tools/{slug}', [ConverterController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('tools.show');

Route::prefix('convert')
    ->name('convert.')
    ->middleware('throttle:30,1')
    ->group(function () {
        Route::post('/image', [ConverterController::class, 'convertImages'])->name('image');
        Route::post('/image-to-pdf', [ConverterController::class, 'imagesToPdf'])->name('image-to-pdf');
        Route::post('/merge-pdf', [ConverterController::class, 'mergePdfs'])->name('merge-pdf');
        Route::post('/split-pdf', [ConverterController::class, 'splitPdf'])->name('split-pdf');
        Route::post('/rotate-pdf', [ConverterController::class, 'rotatePdf'])->name('rotate-pdf');
    });
