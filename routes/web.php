<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ReservationReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/admin/laporan/cetak', ReservationReportController::class)
    ->middleware('auth')
    ->name('reports.reservations.print');
