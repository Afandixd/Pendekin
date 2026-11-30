<?php

use App\Http\Controllers\LinkController;
use Illuminate\Support\Facades\Route;

// Membuat short link
Route::post('/links', [LinkController::class, 'store']);

// Fitur milik pengguna, dikenali lewat header X-Owner-Token
Route::get('/links', [LinkController::class, 'index']);
Route::get('/links/{code}/stats', [LinkController::class, 'stats']);
Route::patch('/links/{code}/deactivate', [LinkController::class, 'deactivate']);
Route::patch('/links/{code}/activate', [LinkController::class, 'activate']);
Route::delete('/links/{code}', [LinkController::class, 'destroy']);
