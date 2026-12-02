<?php

use App\Enums\Role;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocumentVerificationController;
use App\Http\Controllers\InvoicePrintController;
use App\Http\Controllers\LabAttachmentController;
use App\Http\Controllers\PatientAttachmentController;
use App\Http\Controllers\PortalDocumentController;
use App\Http\Controllers\PreferenceController;
use App\Http\Controllers\PrescriptionPrintController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\TwoFactorChallengeController;
use App\Livewire\Pages;
use App\Livewire\Portal;
use Illuminate\Support\Facades\Route;

// Language switch is available before and after sign-in (session only).
Route::post('/locale', [PreferenceController::class, 'locale'])->middleware('throttle:30,1')->name('locale');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'show'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'verify'])->middleware('throttle:5,1')->name('two-factor.verify');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/portal/password', Portal\Password::class)->middleware('role:patient')->name('portal.password');
});

// Patient portal: identity is ALWAYS taken from the authenticated user (users.patient_id), never from the URL/request.
Route::middleware(['auth', 'role:patient', 'pwchange'])->prefix('portal')->group(function () {
    Route::get('/', Portal\Home::class)->name('portal');
    Route::get('/book', Portal\Book::class)->name('portal.book');
    Route::get('/prescriptions/{prescription}', [PortalDocumentController::class, 'prescription'])->name('portal.rx');
    Route::get('/labs/{lab}/attachment', [PortalDocumentController::class, 'lab'])->name('portal.lab');
});

Route::middleware(['auth', 'role:'.implode(',', Role::staff()), 'twofactor'])->group(function () {
    Route::post('/branch', [PreferenceController::class, 'branch'])->name('branch');
    Route::get('/security', Pages\SecurityPage::class)->name('security');

    // 1. Dashboard  2. Appointments & live queue
    Route::get('/', Pages\DashboardPage::class)->middleware('can:dashboard.view')->name('dashboard');
    Route::get('/appointments', Pages\AppointmentsPage::class)->middleware('can:appointments.view')->name('appointments');

    // 3. Patients & EMR
    Route::middleware('can:patients.view')->group(function () {
        Route::get('/patients', Pages\PatientsPage::class)->name('patients');
        Route::get('/patients/{patient}', Pages\PatientProfilePage::class)->name('patients.show');
        Route::get('/patients/{patient}/attachments/{attachment}', PatientAttachmentController::class)->name('patients.attachment');
    });

    // 4. Consultation, e-prescription, lab & radiology
    Route::get('/consultation/{appointment?}', Pages\ConsultationPage::class)->middleware('can:consultation.access')->name('consultation');
    Route::get('/lab', Pages\LabPage::class)->middleware('can:lab.view')->name('lab');
    Route::get('/labs/{lab}/attachment', LabAttachmentController::class)->name('labs.attachment');
    Route::get('/prescriptions/{prescription}/print', PrescriptionPrintController::class)->name('prescriptions.print');

    // 5. Clinics, doctors, services, pharmacy stock
    Route::get('/doctors', Pages\DoctorsPage::class)->middleware('can:catalog.view')->name('doctors');
    Route::get('/inventory', Pages\InventoryPage::class)->middleware('can:inventory.view')->name('inventory');

    // 6. Billing, insurance & treasury
    Route::get('/billing', Pages\BillingPage::class)->middleware('can:billing.view')->name('billing');
    Route::get('/invoices/{invoice}/print', InvoicePrintController::class)->middleware('can:billing.view')->name('invoices.print');
    Route::get('/insurance', Pages\ClaimsPage::class)->middleware('can:insurance.view')->name('insurance');
    Route::get('/treasury', Pages\TreasuryPage::class)->middleware('can:treasury.manage')->name('treasury');

    // 7. Reports
    Route::middleware('can:reports.view')->group(function () {
        Route::get('/reports', Pages\ReportsPage::class)->name('reports');
        Route::get('/reports/exports/{file}', ReportExportController::class)->where('file', '[A-Za-z0-9_\-]+\.csv')->name('reports.download');
    });

    // 8. Users, roles, audit & settings
    Route::get('/users', Pages\UsersPage::class)->middleware('can:users.manage')->name('users');
    Route::get('/settings', Pages\SettingsPage::class)->middleware('can:settings.manage')->name('settings');
});

// Public QR verification of printed documents (signed URL; shows no PHI beyond initials).
Route::get('/verify/rx/{prescription}', [DocumentVerificationController::class, 'prescription'])->middleware(['signed', 'throttle:30,1'])->name('verify.rx');
Route::get('/verify/invoice/{invoice}', [DocumentVerificationController::class, 'invoice'])->middleware(['signed', 'throttle:30,1'])->name('verify.invoice');

/*
SYSTEM DESIGN:
Route map ordered like the clinical workflow. Layered security: guest/auth -> staff role gate -> ability gate (can:, config/permissions.php)
-> Livewire component re-authorisation -> Policy (object level, IDOR). Login throttled to 5 attempts/min.

DATA STRUCTURE:
Route table (trie/hash lookup by Laravel router).
*/
