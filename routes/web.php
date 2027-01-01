<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ModerationController;
use App\Http\Controllers\Admin\ProviderVerificationController;
use App\Http\Controllers\AidRequestController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\BrowseController;
use App\Http\Controllers\CommitmentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

// Guest-only routes (FR1)
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    // Rate limit login attempts against brute force. 60/minute per IP is a
    // deterrent for scripted attacks while leaving room for the automated
    // browser test suite, which performs many logins from 127.0.0.1.
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:60,1');
    Route::get('forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    // Throttled against mail flooding — an unthrottled reset endpoint lets
    // anyone spam arbitrary inboxes through the system.
    Route::post('forgot-password', [ForgotPasswordController::class, 'store'])->name('password.email')->middleware('throttle:6,1');
    Route::get('reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [ResetPasswordController::class, 'store'])->name('password.update');
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    // Throttled against scripted mass account creation.
    Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:10,1');
});

// Authenticated routes — 'active' kicks out suspended accounts even mid-session
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    // Landing after login: each role goes to its own home screen
    Route::get('dashboard', function () {
        $user = auth()->user();

        return match (true) {
            $user->isAdmin() => redirect()->route('admin.dashboard'),
            $user->isProvider() => redirect()->route('browse.index'),
            default => redirect()->route('requests.index'),
        };
    })->name('dashboard');

    // FR3: profile management (all roles)
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // The request detail page is shared across roles; each role's
    // middleware still guards what they can DO on it.
    Route::get('requests/{aidRequest}', [AidRequestController::class, 'show'])
        ->name('requests.show')
        ->whereNumber('aidRequest');

    // FR12: impact reports, scoped per role
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');

    // ---------- Requester (FR4, FR5) ----------
    Route::middleware('role:requester')->group(function () {
        Route::get('requests', [AidRequestController::class, 'index'])->name('requests.index');
        Route::get('requests/create', [AidRequestController::class, 'create'])->name('requests.create');
        Route::post('requests', [AidRequestController::class, 'store'])->name('requests.store');
        Route::get('requests/{aidRequest}/edit', [AidRequestController::class, 'edit'])->name('requests.edit')->whereNumber('aidRequest');
        Route::patch('requests/{aidRequest}', [AidRequestController::class, 'update'])->name('requests.update')->whereNumber('aidRequest');
        Route::patch('requests/{aidRequest}/withdraw', [AidRequestController::class, 'withdraw'])->name('requests.withdraw')->whereNumber('aidRequest');
        Route::patch('requests/{aidRequest}/received', [AidRequestController::class, 'markReceived'])->name('requests.received')->whereNumber('aidRequest');
    });

    // ---------- Provider (FR6, FR7, FR8) ----------
    Route::middleware('role:provider')->group(function () {
        Route::get('browse', [BrowseController::class, 'index'])->name('browse.index');
        Route::get('commitments', [CommitmentController::class, 'index'])->name('commitments.index');
        Route::post('requests/{aidRequest}/commit', [CommitmentController::class, 'store'])->name('commitments.store')->whereNumber('aidRequest');
        Route::patch('commitments/{commitment}', [CommitmentController::class, 'update'])->name('commitments.update')->whereNumber('commitment');
    });

    // ---------- Administrator (FR9, FR10, FR11) ----------
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::patch('providers/{user}', [ProviderVerificationController::class, 'update'])->name('providers.update')->whereNumber('user');
        Route::get('providers/{user}/document', [ProviderVerificationController::class, 'document'])->name('providers.document')->whereNumber('user');
        Route::delete('requests/{aidRequest}', [ModerationController::class, 'destroy'])->name('requests.remove')->whereNumber('aidRequest');
        Route::get('categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::patch('categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update')->whereNumber('category');
    });
});
