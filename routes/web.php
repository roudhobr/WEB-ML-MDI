<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PredictController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::get('/deteksi', [PredictController::class, 'create'])->name('predict.create');
Route::post('/deteksi', [PredictController::class, 'store'])->name('predict.store');
Route::get('/prediksi/{prediction}', [PredictController::class, 'show'])->name('predictions.show');
Route::delete('/prediksi/{prediction}', [PredictController::class, 'destroy'])->name('predictions.destroy');

Route::get('/riwayat', [HistoryController::class, 'index'])->name('history.index');
Route::delete('/riwayat/simulasi', [HistoryController::class, 'clearSimulations'])->name('history.clear-simulations');

Route::get('/evaluasi', [EvaluationController::class, 'index'])->name('evaluation.index');
Route::get('/dokumentasi', [PageController::class, 'documentation'])->name('documentation');

Route::get('/media/{file}', [MediaController::class, 'show'])->name('media.show');
