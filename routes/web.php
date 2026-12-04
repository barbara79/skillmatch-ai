<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\CvDocumentController;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::post('/cv-documents', [CvDocumentController::class, 'store'])
        ->name('cv-documents.store');

    Route::get('/cv-documents/{cvDocument}/download', [
        CvDocumentController::class,
        'download',
    ])->name('cv-documents.download');

    Route::put('/cv-documents/master', [
        CvDocumentController::class,
        'replaceMaster',
    ])->name('cv-documents.master.replace');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
