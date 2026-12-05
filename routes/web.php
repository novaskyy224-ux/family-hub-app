<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FamilyController;
use App\Http\Controllers\FamilyInvitationAcceptanceController;
use App\Http\Controllers\FamilyInvitationController;
use App\Http\Controllers\FamilyMemberController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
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

    // Family Invitations
    Route::post('/families/{family}/invitations', [FamilyInvitationController::class, 'store'])
        ->name('families.invitations.store');

    // Family Invitation Acceptance
    Route::get('/invitations/{token}', [FamilyInvitationAcceptanceController::class, 'show'])
        ->name('invitations.show');

    Route::post('/invitations/{token}/accept', [FamilyInvitationAcceptanceController::class, 'accept'])
        ->name('invitations.accept');

    Route::delete('/families/{family}/members/{member}', [FamilyMemberController::class, 'remove'])
        ->name('families.members.remove');

    Route::patch('/families/{family}/members/{member}/role', [FamilyMemberController::class, 'updateRole'])
        ->name('families.members.update-role');

    // Family Finance
    Route::get('/families/{family}/finance', [FinanceController::class, 'index'])->name('families.finance.index');

    // Family Transactions
    Route::post('/families/{family}/transactions', [TransactionController::class, 'store'])
        ->name('families.transactions.store');

    Route::patch('/families/{family}/transactions/{transaction}', [TransactionController::class, 'update'])
        ->name('families.transactions.update');

    Route::delete('/families/{family}/transactions/{transaction}', [TransactionController::class, 'destroy'])
        ->name('families.transactions.destroy');
});
