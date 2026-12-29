<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

// Customer Controllers
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\CustomerDashboardController;
use App\Http\Controllers\CustomerProfileController;
use App\Http\Controllers\CustomerBookingController;
use App\Http\Controllers\UserCustomController;

// Admin Controllers
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminBookingController;
use App\Http\Controllers\AdminProductionController;
use App\Http\Controllers\AdminProductionLineController;
use App\Http\Controllers\UserAdminController;
use App\Http\Controllers\DosimeterController;
use App\Http\Controllers\PorterController;
use App\Http\Controllers\WarehousePicController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ProductTestingController;
use App\Http\Controllers\EbeamWeeklyRecordController;

/*
|--------------------------------------------------------------------------
| 1. PUBLIC LANDING & REDIRECTOR
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    // Keep the two authentication contexts strictly separated.
    // Customer accounts live on the `customer` guard; staff live on `admin`.
    if (Auth::guard('customer')->check()) {
        return redirect()->route('customer.dashboard');
    }

    if (Auth::guard('admin')->check()) {
        return redirect()->route('admin.dashboard');
    }

    return view('landing');
})->name('landing');


// Password recovery uses separate brokers and token tables for staff and customers.
foreach (['admin', 'customer'] as $portal) {
    Route::prefix($portal)->middleware(['nocache', 'throttle:6,1'])->group(function () use ($portal) {
        Route::get('/forgot-password', [\App\Http\Controllers\PasswordRecoveryController::class, 'requestForm'])->defaults('portal', $portal)->name($portal . '.password.request');
        Route::post('/forgot-password', [\App\Http\Controllers\PasswordRecoveryController::class, 'sendLink'])->defaults('portal', $portal)->name($portal . '.password.email');
        Route::get('/reset-password/{token}', [\App\Http\Controllers\PasswordRecoveryController::class, 'resetForm'])->defaults('portal', $portal)->name($portal . '.password.reset');
        Route::post('/reset-password', [\App\Http\Controllers\PasswordRecoveryController::class, 'reset'])->defaults('portal', $portal)->name($portal . '.password.update');
    });
}

/*
|--------------------------------------------------------------------------
| 2. CUSTOMER ROUTES (GUEST & AUTHENTICATED)
|--------------------------------------------------------------------------
*/
Route::prefix('customer')->middleware('nocache')->group(function () {
    // Guest Routes
    Route::get('/register', [CustomerAuthController::class, 'showRegister'])->name('customer.register');
    Route::post('/register', [CustomerAuthController::class, 'register'])->middleware('throttle:5,1');
    Route::get('/login', [CustomerAuthController::class, 'showLogin'])->name('customer.login');
    Route::post('/login', [CustomerAuthController::class, 'login'])->middleware('throttle:5,1');

    // Authenticated Customer Routes (Guard: customer)
    Route::middleware(['auth:customer', 'customer.only', 'auth.session'])->group(function () {
        Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('customer.logout');
        // Dashboard
        Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('customer.dashboard');

        // Profile Completion
        Route::get('/profile/complete', [CustomerProfileController::class, 'showCompleteProfile'])->name('customer.profile.complete');
        Route::post('/profile/complete', [CustomerProfileController::class, 'completeProfile'])->name('customer.profile.complete.store');

        // Booking System
        Route::get('/booking/create', [CustomerBookingController::class, 'create'])->name('customer.booking.create');
        Route::post('/booking/store', [CustomerBookingController::class, 'store'])->name('customer.booking.store');
        Route::get('/booking/{id}', [CustomerBookingController::class, 'show'])->name('customer.booking.show');
        Route::get('/booking/{id}/print', [CustomerBookingController::class, 'print'])->name('customer.booking.print');

        // General Profile & Settings
        Route::get('/profile', [UserCustomController::class, 'index'])->name('customer.profile');
        Route::get('/profile/edit', [CustomerProfileController::class, 'edit'])->name('customer.profile.edit');
        Route::put('/profile/update', [CustomerProfileController::class, 'update'])->name('customer.profile.update');
        Route::put('/profile/password', [CustomerProfileController::class, 'updatePassword'])->name('customer.profile.password');
        Route::get('/history', [UserCustomController::class, 'history'])->name('customer.history');
    });
});


/*
|--------------------------------------------------------------------------
| 3. ADMIN AUTH ROUTES (GUEST ONLY)
|--------------------------------------------------------------------------
*/
// Language switch (ID/EN) for both portals, available before and after sign-in.
Route::post('/locale', function (\Illuminate\Http\Request $request) {
    $request->validate(['locale' => ['required', 'in:'.implode(',', \App\Http\Middleware\SetLocale::SUPPORTED)]]);
    $request->session()->put('locale', $request->input('locale'));

    return back();
})->middleware('throttle:30,1')->name('locale.switch');

Route::prefix('admin')->middleware('nocache')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:5,1');
});


/*
|--------------------------------------------------------------------------
| 4. SECURE ADMIN ROUTES (HARUS LOGIN SEBAGAI ADMIN)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')
    ->middleware(['auth:admin', 'auth.session', 'nocache', 'superadmin.audit', 'confirm.delete'])
    ->group(function () {
        Route::get('/trash', [\App\Http\Controllers\TrashController::class,'index'])->middleware('role:superadmin')->name('admin.trash.index');
        Route::post('/trash/{id}/restore', [\App\Http\Controllers\TrashController::class,'restore'])->whereNumber('id')->middleware('role:superadmin')->name('admin.trash.restore');
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
        // Assisted operations: dedicated permissions enforced in controller, plus admin guard.
        Route::get('/orders/{booking}/quality-review', [\App\Http\Controllers\OperationsEnhancementController::class, 'quality'])->name('admin.enhancements.quality');
        Route::post('/orders/{booking}/quality-review', [\App\Http\Controllers\OperationsEnhancementController::class, 'qualityReview'])->name('admin.enhancements.quality.review');
        Route::get('/orders/{booking}/document-drafts', [\App\Http\Controllers\OperationsEnhancementController::class, 'documents'])->name('admin.enhancements.documents');
        Route::post('/orders/{booking}/document-drafts', [\App\Http\Controllers\OperationsEnhancementController::class, 'generateDraft'])->name('admin.enhancements.documents.generate');
        Route::get('/parameter-templates', [\App\Http\Controllers\OperationsEnhancementController::class, 'templateIndex'])->name('admin.enhancements.templates');
        Route::post('/parameter-templates', [\App\Http\Controllers\OperationsEnhancementController::class, 'storeTemplate'])->name('admin.enhancements.templates.store');
        Route::post('/parameter-templates/{id}/review', [\App\Http\Controllers\OperationsEnhancementController::class, 'approveTemplate'])->whereNumber('id')->name('admin.enhancements.templates.approve');
        Route::post('/batches/{batch}/apply-template', [\App\Http\Controllers\OperationsEnhancementController::class, 'applyTemplate'])->name('admin.enhancements.templates.apply');
        Route::get('/warehouse-movements', [\App\Http\Controllers\OperationsEnhancementController::class, 'warehouse'])->name('admin.enhancements.warehouse');
        Route::post('/warehouse-movements', [\App\Http\Controllers\OperationsEnhancementController::class, 'relocateFromForm'])->name('admin.enhancements.warehouse.relocate');
        Route::get('/operational-audit', [\App\Http\Controllers\OperationsEnhancementController::class, 'auditIndex'])->name('admin.enhancements.audit');
        // Hybrid Workspace: safe, consolidated read views backed by existing data.
        Route::get('/orders', [\App\Http\Controllers\OrderWorkspaceController::class, 'index'])->name('admin.workspace.orders');
        Route::get('/orders/{booking}/process-report.pdf', [\App\Http\Controllers\OrderProcessReportController::class, 'download'])->middleware('role:superadmin|manager|cargo_admin|production')->name('admin.orders.report.pdf');
        Route::get(
            '/orders/{booking}/process-report/print',
            [\App\Http\Controllers\OrderProcessReportController::class, 'printPreview']
        )
            ->middleware('role:superadmin|manager|cargo_admin|production')
            ->name('admin.orders.report.print');
        // Physical dispatch is deliberately separate from production completion.
        Route::get('/orders/{booking}/dispatch', [\App\Http\Controllers\OrderDispatchController::class, 'show'])->middleware('role:superadmin|manager|cargo_admin')->name('admin.dispatch.show');
        Route::post('/orders/{booking}/dispatch/confirm', [\App\Http\Controllers\OrderDispatchController::class, 'confirm'])->middleware('role:superadmin|cargo_admin')->name('admin.dispatch.confirm');
        Route::get('/products/{id}/photo', [AdminBookingController::class, 'productPhoto'])->name('admin.products.photo');
        Route::get('/orders/{booking}/receive', [\App\Http\Controllers\AssistedOperationsController::class, 'receive'])->middleware('role:superadmin|cargo_admin')->name('admin.smart.receive');
        Route::get('/orders/{booking}/batch-plan', [\App\Http\Controllers\AssistedOperationsController::class, 'batchPlan'])->middleware('role:superadmin|production')->name('admin.smart.batch-plan');
        Route::get('/orders/{booking}', [\App\Http\Controllers\OrderWorkspaceController::class, 'show'])->whereNumber('booking')->name('admin.workspace.show');
        Route::get('/tasks', [\App\Http\Controllers\OrderWorkspaceController::class, 'tasks'])->name('admin.workspace.tasks');
        Route::get('/workspace-settings', [\App\Http\Controllers\UnifiedWorkspaceController::class, 'settings'])->name('admin.unified.settings');
        Route::get('/production-board', [\App\Http\Controllers\OrderWorkspaceController::class, 'productionBoard'])->middleware('role:superadmin|manager|production')->name('admin.workspace.production-board');

        Route::middleware('role:superadmin|manager|production')->group(function () {
            Route::get('/ebeam-weekly', [EbeamWeeklyRecordController::class, 'index'])->name('admin.ebeam-weekly.index');
            Route::get('/ebeam-weekly/{record}/preview', [EbeamWeeklyRecordController::class, 'preview'])->whereNumber('record')->name('admin.ebeam-weekly.preview');
            Route::get('/ebeam-weekly/{record}/download', [EbeamWeeklyRecordController::class, 'download'])->whereNumber('record')->name('admin.ebeam-weekly.download');
        });

        Route::middleware('role:superadmin|production')->group(function () {
            Route::get('/ebeam-weekly/create', [EbeamWeeklyRecordController::class, 'create'])->name('admin.ebeam-weekly.create');
            Route::post('/ebeam-weekly', [EbeamWeeklyRecordController::class, 'store'])->name('admin.ebeam-weekly.store');
            Route::get('/ebeam-weekly/{record}/edit', [EbeamWeeklyRecordController::class, 'edit'])->whereNumber('record')->name('admin.ebeam-weekly.edit');
            Route::put('/ebeam-weekly/{record}', [EbeamWeeklyRecordController::class, 'update'])->whereNumber('record')->name('admin.ebeam-weekly.update');
        });


        /*
        |------------------------------------------------------------------
        | A. AKSES BERSAMA (Semua Staff Admin Tanpa Terkecuali)
        |------------------------------------------------------------------
        | Catatan: Route dengan parameter dinamis seperti {id} dipindah ke bawah
        | agar tidak menabrak route statis (seperti /profile/create).
        */
        Route::get('/dashboard', [AdminBookingController::class, 'index'])->name('admin.dashboard');
        Route::get('/profile', [UserAdminController::class, 'index'])->name('admin.profile');
        Route::put('/profile/password', [UserAdminController::class, 'updatePassword'])->name('admin.profile.password');

        // Route::middleware('role:superadmin')

        /*
        |------------------------------------------------------------------
        | B. ROLE: PRODUCTION, MANAGER, SUPERADMIN (Sisi Teknis & Lab)
        |------------------------------------------------------------------
        */
        Route::middleware(['role:superadmin|production'])->group(function () {
            // Data Dosimeter (Sekarang aman dari Cargo Admin)
            Route::get('/dosimeter', [DosimeterController::class, 'index'])->name('admin.dosimeter.index');
            Route::get('/dosimeter/show/{booking_id}', [DosimeterController::class, 'show'])->name('admin.dosimeter.show');
            Route::post('/dosimeter/store-quantity', [DosimeterController::class, 'storeQuantity'])->name('admin.dosimeter.store-quantity');
            Route::post('/dosimeter/store-absorbance/{record_id}', [DosimeterController::class, 'storeAbsorbance'])->name('admin.dosimeter.store-absorbance');
            Route::delete(
                '/dosimeter/details/{detail}',
                [DosimeterController::class, 'destroyDetail']
            )
                ->whereNumber('detail')
                ->name('admin.dosimeter.details.destroy');
            Route::get('/dosimeter/details/{detail}/image', [DosimeterController::class, 'image'])
                ->whereNumber('detail')->name('admin.dosimeter.details.image');

            // Step 1 – Process Parameter Setting
            Route::get('/production/parameter', [AdminProductionController::class, 'parameterSetting'])->name('admin.production.parameter');
            Route::put('/production/batches/{batch}/parameter', [AdminProductionController::class, 'storeParameter'])->name('admin.production.batches.parameter.update');
            Route::post('/production/process', [AdminProductionController::class, 'processBooking'])->name('admin.production.process');

            // Step 2 – Batch Queue & Start Irradiation
            Route::get('/production/', [AdminProductionController::class, 'index'])->name('admin.production.index');
            Route::get('/production/batch-queue', [AdminProductionController::class, 'batchQueue'])->name('admin.production.batch-queue');
            Route::post('/production/batches', [AdminProductionController::class, 'storeBatch'])->name('admin.production.batches.store');
            Route::put('/production/batches/{batch}/start', [AdminProductionController::class, 'startIrradiation'])->name('admin.production.batches.start');
            Route::post('/production/batches/{batch}/sessions/{session}/void', [\App\Http\Controllers\IrradiationSessionController::class, 'void'])->whereNumber('session')->name('admin.production.sessions.void');
            Route::post('/production/batches/{batch}/sessions', [\App\Http\Controllers\IrradiationSessionController::class, 'store'])->name('admin.production.sessions.store');
            Route::get('/production/offline', [AdminProductionController::class, 'offline'])->name('admin.production.offline');

            // Step 3 – Product Finish & Certificate
            Route::get('/production/finish', [AdminBookingController::class, 'finishIndex'])->name('admin.production.finish');
            Route::put('/production/batches/{batch}/finish', [AdminProductionController::class, 'finishBatch'])->name('admin.production.batches.finish');
            Route::get('/production/batches/{id}/certificate', [AdminProductionController::class, 'printCertificate'])->name('admin.production.certificate');

            // Reporting Teknis Nuctech
            // Route::get('/report/nuctech/{type}', [ReportController::class, 'nuctechView'])->name('admin.report.nuctech');
            Route::post('/production/batches/update-duration', [AdminProductionController::class, 'updateDuration'])->name('admin.production.update-duration');
        });

        /*
        |------------------------------------------------------------------
        | C. ROLE: CARGO ADMIN, MANAGER, SUPERADMIN (Logistik & Gudang)
        |------------------------------------------------------------------
        */
        Route::middleware(['role:superadmin|manager|cargo_admin|production'])->group(function () {
            // Customer Management CRUD
            Route::get('/customerList', [CustomerProfileController::class, 'index'])->name('admin.customerList.index');
            // Route::post('/customerList/create', [CustomerProfileController::class, 'store'])->name('admin.customerList.create');
            // Route::post('/customerList/store', [CustomerProfileController::class, 'store'])->name('admin.customerList.store');
            // Route::put('/customerList/{id}', [CustomerProfileController::class, 'updateAdmin'])->name('admin.customerList.update');
            // Route::delete('/customerList/{id}', [CustomerProfileController::class, 'destroy'])->name('admin.customerList.destroy');

            // Booking & Check-in
            Route::get('/bookings', [AdminBookingController::class, 'allOrder'])->name('admin.bookings');
            // Route::get('/bookings/create', [AdminBookingController::class, 'create'])->name('admin.bookings.create');
            // Route::get('/bookings/generate-code', [AdminBookingController::class, 'generateCode']);
            Route::get('/bookings/status/{status}', [AdminBookingController::class, 'statusPage'])->name('admin.bookings.status');

            // Product Testing is a dedicated technical workflow. It does not use customer booking/check-in.
            Route::get('/product-testing', [ProductTestingController::class, 'index'])->middleware('role:superadmin|manager|production')->name('admin.testing.index');
            Route::get('/product-testing/create', [ProductTestingController::class, 'create'])->middleware('role:superadmin|production')->name('admin.testing.create');
            Route::post('/product-testing', [ProductTestingController::class, 'store'])->middleware('role:superadmin|production')->name('admin.testing.store');
            Route::get('/product-testing/{test}/edit', [ProductTestingController::class, 'edit'])->middleware('role:superadmin|production')->name('admin.testing.edit');
            Route::put('/product-testing/{test}', [ProductTestingController::class, 'update'])->middleware('role:superadmin|production')->name('admin.testing.update');
            Route::get('/product-testing/{test}/parameters', [ProductTestingController::class, 'parameters'])->middleware('role:superadmin|production')->name('admin.testing.parameters');
            Route::put('/product-testing/{test}/parameters', [ProductTestingController::class, 'storeParameters'])->middleware('role:superadmin|production')->name('admin.testing.parameters.update');
            Route::get('/product-testing/{test}/report', [ProductTestingController::class, 'report'])->middleware('role:superadmin|manager|production')->name('admin.testing.report');
            Route::get('/product-testing/{test}/image', [ProductTestingController::class, 'image'])->middleware('role:superadmin|manager|production')->name('admin.testing.image');
            Route::put('/product-testing/{test}/dosimeters', [ProductTestingController::class, 'storeDosimeters'])->middleware('role:superadmin|production')->name('admin.testing.dosimeters.update');

            // Warehouse check-in is an operational action and is available to cargo/production staff.
            Route::post('/bookings/checkin', [AdminBookingController::class, 'checkIn'])->middleware('role:superadmin|cargo_admin')->name('admin.bookings.checkin');
            Route::post('/bookings/{id}/placement', [AdminBookingController::class, 'storePlacement'])->middleware('role:superadmin|cargo_admin')->name('admin.bookings.storePlacement');
            // Route::post('/bookings/store', [AdminBookingController::class, 'store'])->name('admin.bookings.store');
            // Route::post('/bookings/checkin', [AdminBookingController::class, 'checkIn'])->middleware('role:superadmin|cargo_admin')->name('admin.bookings.checkin');
            // Route::put('/bookings/{id}/status', [AdminBookingController::class, 'updateStatus'])->name('admin.bookings.update-status');
            // Route::get('/bookings/{id}/invoice', [AdminBookingController::class, 'previewInvoice'])->name('admin.bookings.invoice');
            // Route::put('/bookings/{id}/payment-status', [AdminProductionController::class, 'updatePaymentStatus'])->name('admin.bookings.paymentStatus');
            // Route::get('/bookings/{id}/edit', [AdminBookingController::class, 'edit'])->name('admin.bookings.edit');
            // Route::put('/bookings/{id}', [AdminBookingController::class, 'update'])->name('admin.bookings.update');

            // Relokasi Produksi
            Route::post('/production/relocate', [AdminBookingController::class, 'relocatePallet'])->middleware('role:superadmin|cargo_admin')->name('admin.production.relocate-pallet');

            // Pallet Gudang Management
            Route::get('/pallets', [AdminBookingController::class, 'palletIndex'])->name('admin.pallets.index');
            Route::post('/pallets/store', [AdminBookingController::class, 'palletStore'])->middleware('role:superadmin|cargo_admin')->name('admin.pallets.store');
            Route::post('/pallets/generate', [AdminBookingController::class, 'palletGenerate'])->middleware('role:superadmin|cargo_admin')->name('admin.pallets.generate');
            Route::post('/pallets/add-layout', [AdminBookingController::class, 'addLayout'])->middleware('role:superadmin|cargo_admin')->name('admin.pallets.add-layout');

            // Master Data Resources (Porter & PIC)
            Route::resource('porters', PorterController::class)->except('show')->middleware('role:superadmin|manager|cargo_admin')->names('admin.porter');
            Route::resource('warehouse-pics', WarehousePicController::class)->except('show')->middleware('role:superadmin|manager|cargo_admin')->names('admin.warehouse-pics');

            // Laporan Logistik & Umum
            // Route::get('/report', [ReportController::class, 'index'])->name('admin.report.index');
            // Route::get('/report/jts/{type}', [ReportController::class, 'jtsView'])->name('admin.report.jts');
            // Route::get('/report/export/{id}/{type}', [ReportController::class, 'exportExcel'])->whereNumber('id')->name('admin.report.export-excel');
        });

        /*
        |------------------------------------------------------------------
        | REPORT CENTER
        |------------------------------------------------------------------
        | Report Center + download can be opened by operational roles.
        | Individual report families remain role-specific.
        */
        Route::middleware(['role:superadmin|manager|production|cargo_admin'])->group(function () {
            Route::get('/report', [ReportController::class, 'index'])->name('admin.report.index');
            Route::get('/report/export/{id}/{type}', [ReportController::class, 'exportExcel'])->whereNumber('id')->name('admin.report.export-excel');
        });

        Route::middleware(['role:superadmin|manager|production'])->group(function () {
            Route::get('/report/nuctech/{type}', [ReportController::class, 'nuctechView'])->name('admin.report.nuctech');
        });

        Route::middleware(['role:superadmin|manager|cargo_admin'])->group(function () {
            Route::get('/report/jts/{type}', [ReportController::class, 'jtsView'])->name('admin.report.jts');
        });

        /*
        |------------------------------------------------------------------
        | D. ROLE: MANAGER & SUPERADMIN (Manajemen User & Approval Bisnis)
        |------------------------------------------------------------------
        */
        Route::middleware(['role:superadmin|manager'])->group(function () {
            // Monitor Bisnis & Approval
            Route::get('/business', [AdminBookingController::class, 'businessIndex'])->name('admin.business.index');
            Route::get('/business/{id}/detail', [AdminBookingController::class, 'businessDetail'])->name('admin.business.detail');

            // Manajemen Akun Staf Admin Internal
            Route::get('/profile/list', [UserAdminController::class, 'profileList'])->name('admin.profile.profileList');
            // Route::get('/profile/create', [UserAdminController::class, 'create'])->name('admin.profile.create');
            // Route::post('/profile/store', [UserAdminController::class, 'store'])->name('admin.profile.store');

            // Master Data Mesin Penyinaran
            Route::resource('production-lines', AdminProductionLineController::class)
                ->except(['show', 'create', 'edit'])
                ->names('admin.production-lines');
        });

        /*
        |------------------------------------------------------------------
        | E. ROLE: SUPERADMIN ONLY (Keamanan Tinggi & Tindakan Destruktif)
        |------------------------------------------------------------------
        */
        Route::middleware(['role:superadmin'])->group(function () {
            Route::post('/customerList/create', [CustomerProfileController::class, 'store'])->name('admin.customerList.create');
            Route::post('/customerList/store', [CustomerProfileController::class, 'store'])->name('admin.customerList.store');
            Route::put('/customerList/{id}', [CustomerProfileController::class, 'updateAdmin'])->name('admin.customerList.update');
            Route::delete('/customerList/{id}', [CustomerProfileController::class, 'destroy'])->name('admin.customerList.destroy');

            Route::get('/bookings/create', [AdminBookingController::class, 'create'])->name('admin.bookings.create');
            Route::get('/bookings/generate-code', [AdminBookingController::class, 'generateCode']);
            // Route::get('/bookings/status/{status}', [AdminBookingController::class, 'statusPage'])->name('admin.bookings.status');
            Route::post('/bookings/store', [AdminBookingController::class, 'store'])->name('admin.bookings.store');
            Route::put('/bookings/{id}/status', [AdminBookingController::class, 'updateStatus'])->name('admin.bookings.update-status');
            Route::get('/bookings/{id}/invoice', [AdminBookingController::class, 'previewInvoice'])->name('admin.bookings.invoice');
            Route::put('/bookings/{id}/payment-status', [AdminProductionController::class, 'updatePaymentStatus'])->name('admin.bookings.paymentStatus');
            Route::get('/bookings/{id}/edit', [AdminBookingController::class, 'edit'])->name('admin.bookings.edit');
            Route::put('/bookings/{id}', [AdminBookingController::class, 'update'])->name('admin.bookings.update');
            Route::get('/bookings/get-code-by-date', [AdminBookingController::class, 'getBookingCodeByDate'])->name('admin.bookings.get-code-by-date');



            // Hanya Superadmin yang boleh menghapus data krusial atau akun orang lain
            Route::delete('/profile/{id}/destroy', [UserAdminController::class, 'destroy'])->whereNumber('id')->name('admin.profile.destroy');
            Route::get('/profile/create', [UserAdminController::class, 'create'])->name('admin.profile.create');
            Route::post('/profile/store', [UserAdminController::class, 'store'])->name('admin.profile.store');

            Route::delete('/bookings/{id}', [AdminBookingController::class, 'destroy'])->name('admin.bookings.destroy');
            Route::delete('/ebeam-weekly/{record}', [EbeamWeeklyRecordController::class, 'destroy'])->whereNumber('record')->name('admin.ebeam-weekly.destroy');
            Route::delete('/product-testing/{test}', [ProductTestingController::class, 'destroy'])->middleware('role:superadmin')->name('admin.testing.destroy');
            Route::delete('/pallets/line/{line}', [AdminBookingController::class, 'deleteLine'])->name('admin.pallets.delete-line');
            Route::delete('/pallets/{id}', [AdminBookingController::class, 'palletDestroy'])->name('admin.pallets.destroy');
        });

        /*
        |------------------------------------------------------------------
        | F. AMAN SINKRONISASI BERSAMA (Route Diletakkan Paling Bawah)
        |------------------------------------------------------------------
        | Sengaja ditaruh di paling bawah agar tidak menabrak route statis
        | seperti '/profile/create' atau '/profile/list'.
        */
        Route::middleware('role:superadmin|manager|production|cargo_admin')->group(function () {
            Route::get('/profile/{id}/edit', [UserAdminController::class, 'edit'])->whereNumber('id')->name('admin.profile.edit');
            Route::put('/profile/{id}/update', [UserAdminController::class, 'update'])->whereNumber('id')->name('admin.profile.update');
        });
    });
