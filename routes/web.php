<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FamilyController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    // Registration
    Route::get('/register', [AuthenticatedSessionController::class, 'createRegistration'])
        ->name('register');

    Route::post('/register', [AuthenticatedSessionController::class, 'register']);

    // Login
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Family Workspace
    Route::get('/families/create', [FamilyController::class, 'create'])
        ->name('families.create');

    Route::post('/families', [FamilyController::class, 'store'])
        ->name('families.store');

    // Logout
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
