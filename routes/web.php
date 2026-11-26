<?php

use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DeviceController;
use App\Http\Controllers\Admin\FamilyController;
use App\Http\Controllers\Admin\RegistrationRequestController;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\FamilyLoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Family\BoardController;
use App\Http\Controllers\Family\BoxController;
use App\Http\Controllers\Family\DiabetesController;
use App\Http\Controllers\Family\GlucoseController;
use App\Http\Controllers\Family\HistoryController;
use App\Http\Controllers\Family\MedicineController;
use App\Http\Controllers\Family\MemberController;
use App\Http\Controllers\Family\RelativeLoginController;
use App\Http\Controllers\Family\ScheduleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Site\AccountRequestController;
use App\Http\Controllers\Site\PageController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

// Public website: no login needed.
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/how-it-works', [PageController::class, 'howItWorks'])->name('site.how');
Route::get('/why-smartmms', [PageController::class, 'why'])->name('site.why');
Route::get('/support', [PageController::class, 'support'])->name('site.support');
Route::get('/faq', [PageController::class, 'faq'])->name('site.faq');

// Request an account. This only sends a request to the company; it does not create a login.
Route::get('/request-account', [AccountRequestController::class, 'create'])->name('site.request');
Route::post('/request-account', [AccountRequestController::class, 'store'])->middleware('throttle:5,10')->name('site.request.store');
Route::get('/request-account/thanks', [AccountRequestController::class, 'thanks'])->name('site.request.thanks');

// Login pages: family logins at /login, company login at /login/system/admin.
Route::middleware('guest')->group(function () {
    Route::get('/login', [FamilyLoginController::class, 'show'])->name('login');
    Route::post('/login', [FamilyLoginController::class, 'store'])->name('login.store');

    Route::get('/login/system/admin', [AdminLoginController::class, 'show'])->name('admin.login');
    Route::post('/login/system/admin', [AdminLoginController::class, 'store'])->name('admin.login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', LogoutController::class)->name('logout');

    Route::middleware('active')->group(function () {
        // Reachable while a temporary password is still in use.
        Route::get('/password/change', [PasswordController::class, 'edit'])->name('password.change');
        Route::put('/password/change', [PasswordController::class, 'update'])->name('password.update');

        Route::middleware('must.change.password')->group(function () {
            // Your own name (families and company).
            Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        });

        Route::middleware('must.change.password')->group(function () {
            // Company area (super admin only).
            Route::prefix('admin')
                ->name('admin.')
                ->middleware('role:'.User::ROLE_SUPER_ADMIN)
                ->group(function () {
                    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

                    // Account requests from the public site.
                    Route::get('requests', [RegistrationRequestController::class, 'index'])->name('requests.index');
                    Route::get('requests/{registrationRequest}', [RegistrationRequestController::class, 'show'])->name('requests.show');
                    Route::get('requests/{registrationRequest}/approve', [RegistrationRequestController::class, 'approveForm'])->name('requests.approve.form');
                    Route::post('requests/{registrationRequest}/approve', [RegistrationRequestController::class, 'approve'])->name('requests.approve');
                    Route::post('requests/{registrationRequest}/reject', [RegistrationRequestController::class, 'reject'])->name('requests.reject');

                    // Families and their owner logins.
                    Route::get('families', [FamilyController::class, 'index'])->name('families.index');
                    Route::get('families/create', [FamilyController::class, 'create'])->name('families.create');
                    Route::post('families', [FamilyController::class, 'store'])->name('families.store');
                    Route::get('families/{family}', [FamilyController::class, 'show'])->name('families.show');
                    Route::get('families/{family}/edit', [FamilyController::class, 'edit'])->name('families.edit');
                    Route::put('families/{family}', [FamilyController::class, 'update'])->name('families.update');
                    Route::delete('families/{family}', [FamilyController::class, 'destroy'])->name('families.destroy');
                    Route::put('families/{family}/wifi', [FamilyController::class, 'wifi'])->name('families.wifi');
                    Route::patch('families/{family}/active', [FamilyController::class, 'toggle'])->name('families.toggle');
                    Route::post('families/{family}/reset-password', [FamilyController::class, 'resetPassword'])->name('families.reset-password');

                    // Box inventory.
                    Route::get('devices', [DeviceController::class, 'index'])->name('devices.index');
                    Route::get('devices/create', [DeviceController::class, 'create'])->name('devices.create');
                    Route::post('devices', [DeviceController::class, 'store'])->name('devices.store');
                    Route::get('devices/{device}', [DeviceController::class, 'show'])->name('devices.show');
                    Route::get('devices/{device}/edit', [DeviceController::class, 'edit'])->name('devices.edit');
                    Route::put('devices/{device}', [DeviceController::class, 'update'])->name('devices.update');
                    Route::get('devices/{device}/setup-sheet', [DeviceController::class, 'sheet'])->name('devices.sheet');
                    Route::patch('devices/{device}/assign', [DeviceController::class, 'assign'])->name('devices.assign');
                    Route::post('devices/{device}/regenerate-token', [DeviceController::class, 'regenerate'])->name('devices.regenerate');
                    Route::post('devices/{device}/test', [DeviceController::class, 'test'])->name('devices.test');
                    Route::delete('devices/{device}', [DeviceController::class, 'destroy'])->name('devices.destroy');

                    Route::get('activity', [ActivityController::class, 'index'])->name('activity.index');
                });

            // Family area (owner and relatives).
            Route::middleware('role:'.User::ROLE_FAMILY_OWNER.','.User::ROLE_FAMILY_USER)->group(function () {
                Route::get('/dashboard', [BoardController::class, 'index'])->name('dashboard');

                // Family members. Other families' members give a 403 page (MemberPolicy).
                Route::get('/members', [MemberController::class, 'index'])->name('members.index');
                Route::get('/members/create', [MemberController::class, 'create'])->name('members.create');
                Route::post('/members', [MemberController::class, 'store'])->name('members.store');
                Route::get('/members/{member}/edit', [MemberController::class, 'edit'])->name('members.edit');
                Route::put('/members/{member}', [MemberController::class, 'update'])->name('members.update');
                Route::delete('/members/{member}', [MemberController::class, 'destroy'])->name('members.destroy');

                // Medicines and dose times (the add-medicine wizard lives at /medicines/create).
                Route::get('/medicines', [MedicineController::class, 'index'])->name('medicines.index');
                Route::get('/medicines/create', [MedicineController::class, 'create'])->name('medicines.create');
                Route::post('/medicines', [MedicineController::class, 'store'])->name('medicines.store');
                Route::get('/medicines/{medicine}/edit', [MedicineController::class, 'edit'])->name('medicines.edit');
                Route::put('/medicines/{medicine}', [MedicineController::class, 'update'])->name('medicines.update');
                Route::patch('/medicines/{medicine}/toggle', [MedicineController::class, 'toggle'])->name('medicines.toggle');
                Route::delete('/medicines/{medicine}', [MedicineController::class, 'destroy'])->name('medicines.destroy');

                Route::get('/medicines/{medicine}/times/create', [ScheduleController::class, 'create'])->name('schedules.create');
                Route::post('/medicines/{medicine}/times', [ScheduleController::class, 'store'])->name('schedules.store');
                Route::get('/times/{schedule}/edit', [ScheduleController::class, 'edit'])->name('schedules.edit');
                Route::put('/times/{schedule}', [ScheduleController::class, 'update'])->name('schedules.update');
                Route::patch('/times/{schedule}/toggle', [ScheduleController::class, 'toggle'])->name('schedules.toggle');
                Route::delete('/times/{schedule}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');

                // Boxes: live status, settings, give to a member, take away (owner only), test.
                Route::get('/boxes', [BoxController::class, 'index'])->name('boxes.index');
                Route::get('/boxes/{device}/edit', [BoxController::class, 'edit'])->name('boxes.edit');
                Route::put('/boxes/{device}', [BoxController::class, 'update'])->name('boxes.update');
                Route::patch('/boxes/{device}/assign', [BoxController::class, 'assign'])->name('boxes.assign');
                Route::patch('/boxes/{device}/unassign', [BoxController::class, 'unassign'])->name('boxes.unassign');
                Route::post('/boxes/{device}/test', [BoxController::class, 'test'])->name('boxes.test');

                // History of doses, with a CSV download that uses the same filters.
                Route::get('/history', [HistoryController::class, 'index'])->name('history.index');
                Route::get('/history/export', [HistoryController::class, 'export'])->name('history.export');

                // Diabetes section: only for members marked "Diabetic".
                Route::get('/diabetes', [DiabetesController::class, 'index'])->name('diabetes.index');
                Route::get('/diabetes/{member}', [DiabetesController::class, 'show'])->name('diabetes.show');
                Route::get('/diabetes/{member}/insulin', [DiabetesController::class, 'insulin'])->name('diabetes.insulin');
                Route::get('/diabetes/{member}/glucose', [GlucoseController::class, 'index'])->name('diabetes.glucose');
                Route::get('/diabetes/{member}/glucose/export', [GlucoseController::class, 'export'])->name('diabetes.glucose.export');
                Route::post('/diabetes/{member}/glucose', [GlucoseController::class, 'store'])->name('diabetes.glucose.store');
                Route::get('/glucose/{reading}/edit', [GlucoseController::class, 'edit'])->name('glucose.edit');
                Route::put('/glucose/{reading}', [GlucoseController::class, 'update'])->name('glucose.update');
                Route::delete('/glucose/{reading}', [GlucoseController::class, 'destroy'])->name('glucose.destroy');

                // Family logins (owner only, FamilyLoginPolicy).
                Route::get('/logins', [RelativeLoginController::class, 'index'])->name('logins.index');
                Route::get('/logins/create', [RelativeLoginController::class, 'create'])->name('logins.create');
                Route::post('/logins', [RelativeLoginController::class, 'store'])->name('logins.store');
                Route::patch('/logins/{user}/toggle', [RelativeLoginController::class, 'toggle'])->name('logins.toggle');
                Route::post('/logins/{user}/reset-password', [RelativeLoginController::class, 'resetPassword'])->name('logins.reset');
            });
        });
    });
});
