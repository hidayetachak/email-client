
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailAccountController;
use App\Http\Controllers\EmailController;

// Guest routes
Route::middleware('guest')->group(function () {
    Route::get('/', function () {
        return view('welcome');
    });

    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Authenticated routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Email accounts
    Route::resource('email-accounts', EmailAccountController::class);
    Route::post('/email-accounts/{emailAccount}/set-default', [EmailAccountController::class, 'setDefault'])->name('email-accounts.set-default');
    
    // Emails
    Route::get('/emails', [EmailController::class, 'index'])->name('emails.index');
    Route::get('/emails/fetch', [EmailController::class, 'fetchEmails'])->name('emails.fetch');
    Route::get('/emails/compose', [EmailController::class, 'compose'])->name('emails.compose');
    Route::post('/emails/send', [EmailController::class, 'send'])->name('emails.send');
    Route::get('/emails/{email}', [EmailController::class, 'show'])->name('emails.show');
    Route::get('/emails/{email}/reply', [EmailController::class, 'reply'])->name('emails.reply');
    Route::get('/emails/{email}/forward', [EmailController::class, 'forward'])->name('emails.forward');
    Route::delete('/emails/{email}', [EmailController::class, 'destroy'])->name('emails.destroy');

    Route::post('/emails/{email}/star', [EmailController::class, 'toggleStar'])->name('emails.star');
    Route::post('/emails/{email}/snooze', [EmailController::class, 'snooze'])->name('emails.snooze');
    Route::post('/emails/{email}/label', [EmailController::class, 'toggleLabel'])->name('emails.label');
    Route::post('/emails/draft', [EmailController::class, 'saveDraft'])->name('emails.draft');
});