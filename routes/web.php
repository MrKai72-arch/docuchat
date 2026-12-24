<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Breeze menghantar pengguna ke "dashboard" selepas log masuk; halaman utama aplikasi ialah senarai dokumen
Route::redirect('/dashboard', '/documents')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('/documents', [DocumentController::class, 'store'])->middleware('throttle:uploads')->name('documents.store');
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

    Route::get('/documents/{document}/chat', [ChatController::class, 'show'])->name('documents.chat');
    Route::post('/documents/{document}/chat', [ChatController::class, 'store'])->middleware('throttle:chat')->name('documents.ask');
});

require __DIR__.'/auth.php';