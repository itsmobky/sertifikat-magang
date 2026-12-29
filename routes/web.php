<?php

use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ParticipantController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'public.home')->name('home');
Route::post('/verifikasi', [VerificationController::class, 'store'])->middleware('throttle:10,1')->name('verification.store');
Route::get('/verifikasi/{reference}', [VerificationController::class, 'show'])->middleware('throttle:30,1')->name('verification.show');
Route::get('/verifikasi/t/{token}', [VerificationController::class, 'showByToken'])->middleware('throttle:30,1')->name('verification.token');
Route::get('/verifikasi/{reference}/pdf', [VerificationController::class, 'pdf'])->middleware('throttle:30,1')->name('verification.pdf');
Route::get('/login', fn () => auth()->check() ? redirect()->route('admin.dashboard') : view('auth.login'))->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:5,1'])->name('login.store');
Route::get('/login/otp', [AuthController::class, 'showOtpForm'])->middleware('guest')->name('login.otp.form');
Route::post('/login/otp', [AuthController::class, 'verifyOtp'])->middleware(['guest', 'throttle:10,1'])->name('login.otp.verify');
Route::post('/login/otp/resend', [AuthController::class, 'resendOtp'])->middleware(['guest', 'throttle:10,1'])->name('login.otp.resend');
Route::get('/lupa-password', [AuthController::class, 'showForgotForm'])->middleware('guest')->name('password.otp.request');
Route::post('/lupa-password', [AuthController::class, 'sendForgotOtp'])->middleware(['guest', 'throttle:10,1'])->name('password.otp.email');
Route::get('/lupa-password/reset', [AuthController::class, 'showResetForm'])->middleware('guest')->name('password.otp.form');
Route::post('/lupa-password/reset', [AuthController::class, 'resetPassword'])->middleware(['guest', 'throttle:10,1'])->name('password.otp.reset');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::prefix('admin')->middleware('auth')->group(function () {
    // Kedua role: input/edit peserta, draft, evaluasi, pengajuan, profil.
    Route::middleware('role:Admin,Petugas')->group(function () {
        Route::get('/', [AdministrationController::class, 'dashboard'])->name('admin.dashboard');
        Route::patch('/peserta/{pesertum}/archive', [ParticipantController::class, 'archive'])->name('peserta.archive');
        Route::patch('/peserta/{pesertum}/selesai', [ParticipantController::class, 'complete'])->name('peserta.complete');
        Route::resource('peserta', ParticipantController::class)->except(['destroy']);
        Route::get('/sertifikat', [AdministrationController::class, 'certificates'])->name('certificates.index');
        Route::get('/sertifikat/draft/create', [AdministrationController::class, 'createDraft'])->name('certificates.create');
        Route::post('/sertifikat/draft', [AdministrationController::class, 'storeDraft'])->name('certificates.store');
        Route::put('/sertifikat/{certificate}', [AdministrationController::class, 'updateDraft'])->name('certificates.update');
        Route::get('/sertifikat/{certificate}/preview', [AdministrationController::class, 'preview'])->name('certificates.preview');
        Route::get('/sertifikat/{certificate}/pdf', [AdministrationController::class, 'pdf'])->name('certificates.pdf');
        Route::post('/sertifikat/{certificate}/ajukan', [AdministrationController::class, 'submit'])->name('certificates.submit');
        Route::put('/sertifikat/{certificate}/evaluasi', [AdministrationController::class, 'updateEvaluation'])->name('certificates.evaluation');
        Route::get('/sertifikat/{certificate}', [AdministrationController::class, 'certificate'])->name('certificates.show');
        Route::get('/persetujuan', [AdministrationController::class, 'approval'])->name('approval');
        Route::get('/profile', [AdministrationController::class, 'profile'])->name('profile');
        Route::put('/profile', [AdministrationController::class, 'updateProfile'])->name('profile.update');
        Route::put('/password', [AdministrationController::class, 'password'])->middleware('throttle:5,1')->name('password.update');
    });

    // Admin saja: hapus, persetujuan, penerbitan, template, audit.
    Route::middleware('role:Admin')->group(function () {
        Route::delete('/peserta/{pesertum}', [ParticipantController::class, 'destroy'])->name('peserta.destroy');
        Route::post('/sertifikat/{certificate}/setujui', [AdministrationController::class, 'approve'])->name('certificates.approve');
        Route::delete('/sertifikat/{certificate}', [AdministrationController::class, 'destroyCertificate'])->name('certificates.destroy');
        Route::post('/sertifikat/{certificate}/terbitkan', [AdministrationController::class, 'issue'])->name('certificates.issue');
        Route::post('/sertifikat/{certificate}/cabut', [AdministrationController::class, 'revoke'])->name('certificates.revoke');
        Route::put('/template/verifikasi', [AdministrationController::class, 'updateVerification'])->name('template.verification');
        Route::get('/template', [AdministrationController::class, 'template'])->name('template');
        Route::get('/audit', [AdministrationController::class, 'audit'])->name('audit');
    });
});
