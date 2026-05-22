<?php

use App\Http\Controllers\SentimentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SentimentController::class, 'index'])->name('sentiment.index');
Route::post('/analyze', [SentimentController::class, 'analyze'])->name('sentiment.analyze');
Route::get('/history', [SentimentController::class, 'history'])->name('sentiment.history');
Route::delete('/history/{sentimentHistory}', [SentimentController::class, 'destroy'])->name('sentiment.destroy');
