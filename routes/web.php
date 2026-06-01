<?php

use App\Http\Controllers\AttachmentController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/', function () {
    return redirect()->route('dashboard');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Volt::route('dashboard', 'dashboard')->name('dashboard');

    // Patients
    Volt::route('patients', 'patients.index')->name('patients.index');
    Volt::route('patients/create', 'patients.create')->name('patients.create');
    Volt::route('patients/{patient}', 'patients.show')->name('patients.show');
    Volt::route('patients/{patient}/edit', 'patients.edit')->name('patients.edit');

    // Medical cases
    Volt::route('cases', 'cases.index')->name('cases.index');
    Volt::route('patients/{patient}/cases/create', 'cases.create')->name('cases.create');
    Volt::route('cases/{case}', 'cases.show')->name('cases.show');
    Volt::route('cases/{case}/edit', 'cases.edit')->name('cases.edit');

    // Appointments
    Volt::route('appointments', 'appointments.index')->name('appointments.index');

    // Attachments
    Volt::route('attachments', 'attachments.index')->name('attachments.index');
    Route::get('attachments/{attachment}/download', [AttachmentController::class, 'download'])->name('attachments.download');
    Route::get('attachments/{attachment}/preview', [AttachmentController::class, 'preview'])->name('attachments.preview');

    // Global search
    Volt::route('search', 'search')->name('search');
});

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');
});

require __DIR__.'/auth.php';
