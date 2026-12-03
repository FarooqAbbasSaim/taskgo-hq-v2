<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\RoutingController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Admin\SystemSettingsController;
use App\Http\Controllers\Admin\CorporateRegistrationsController;
use App\Http\Controllers\Admin\DisposableEmailAuditLogsController;
use App\Http\Controllers\Admin\CrmAuthEventsController;
use App\Http\Controllers\Admin\CreditUsageLogsController;
use App\Http\Controllers\Admin\PatientAuthEventsController;
use App\Http\Controllers\Admin\PlatformInsightsController;
use App\Http\Controllers\Admin\CcsFormTemplatesController;
use App\Http\Controllers\Admin\SopCatalogController;
use App\Http\Controllers\Admin\SupportTicketController;
use App\Http\Controllers\Admin\SupportViewSessionsController;

// Test route
Route::get('/test', function () {
    return 'Application is working!';
});

// Debug session route
Route::get('/debug-session', function () {
    return response()->json([
        'session_id' => session()->getId(),
        'is_loading' => session('is_loading', false),
        'all_session' => session()->all(),
        'config_debug' => config('app.debug')
    ]);
});

// Test loading state route
Route::get('/test-loading', function () {
    session(['is_loading' => true]);
    return redirect('/login');
});

// Clear loading state route
Route::get('/clear-loading', function () {
    session()->forget('is_loading');
    return redirect('/login');
});

// Test loading with delay route
Route::get('/test-loading-delay', function () {
    session(['is_loading' => true]);
    
    // Show loading state for 5 seconds then clear it
    return response()->view('auth.login')->withHeaders([
        'Refresh' => '5; url=/clear-loading'
    ]);
});

// Force clear all session data
Route::get('/force-clear-session', function () {
    session()->flush();
    return redirect('/login')->with('info', 'Session cleared completely');
});

// Test session save
Route::get('/test-session-save', function () {
    session(['test_value' => 'saved_at_' . now()]);
    session()->save(); // Force save
    return response()->json([
        'message' => 'Session saved',
        'test_value' => session('test_value'),
        'session_id' => session()->getId()
    ]);
});

// Test 404 route (for testing custom error pages)
Route::get('/test-404', function () {
    abort(404);
});

// Dashboard API routes (no authentication required for now)
Route::prefix('api/dashboard')->group(function () {
    Route::get('/appointments', [\App\Http\Controllers\Api\DashboardController::class, 'getAppointmentsData']);
    Route::get('/rx-orders', [\App\Http\Controllers\Api\DashboardController::class, 'getRxOrdersData']);
    Route::get('/rx-users', [\App\Http\Controllers\Api\DashboardController::class, 'getRxUsersData']);
    Route::get('/total-pharmacies', [\App\Http\Controllers\Api\DashboardController::class, 'getTotalPharmaciesData']);
    Route::get('/openai-usage', [\App\Http\Controllers\Api\DashboardController::class, 'getOpenAIUsageData']);
});

// Customers API routes (HQ authenticated)
Route::middleware(['auth:hq'])->prefix('api/customers')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\CustomerController::class, 'getCustomersData']);
    Route::post('/', [\App\Http\Controllers\Api\CustomerController::class, 'store']);
    Route::get('/inactive', [\App\Http\Controllers\Api\CustomerController::class, 'getInactiveCustomersData']);
    Route::get('/archived', [\App\Http\Controllers\Api\CustomerController::class, 'getArchivedCustomersData']);
    Route::get('/frozen', [\App\Http\Controllers\Api\CustomerController::class, 'getFrozenCustomersData']);
    Route::post('/change-status', [\App\Http\Controllers\Api\CustomerController::class, 'changeCustomerStatus']);
    Route::post('/add-package/{customer}', [\App\Http\Controllers\Api\CustomerController::class, 'addPackagePlan']);
    Route::post('/update-package/{customer}', [\App\Http\Controllers\Api\CustomerController::class, 'updatePackagePlan']);
    Route::post('/change-subscription-status', [\App\Http\Controllers\Api\CustomerController::class, 'changeSubscriptionStatus']);
    Route::post('/{id}/resend-activation', [\App\Http\Controllers\Api\CustomerController::class, 'resendActivation']);
    Route::post('/{customerId}/users/{userId}/send-password-reset', [\App\Http\Controllers\Api\CustomerController::class, 'sendPasswordReset']);
    Route::post('/{customerId}/users/{userId}/support-view', [\App\Http\Controllers\Api\CustomerController::class, 'createSupportView']);
    Route::get('/{customerId}/mvp/overview', [\App\Http\Controllers\Api\CustomerMvpController::class, 'overview']);
    Route::get('/{customerId}/mvp/schools', [\App\Http\Controllers\Api\CustomerMvpController::class, 'schools']);
    Route::get('/{customerId}/mvp/companies', [\App\Http\Controllers\Api\CustomerMvpController::class, 'companies']);
    Route::get('/{customerId}/mvp/participants', [\App\Http\Controllers\Api\CustomerMvpController::class, 'participants']);
    Route::get('/{customerId}/mvp/schools/{id}', [\App\Http\Controllers\Api\CustomerMvpController::class, 'showSchool']);
    Route::put('/{customerId}/mvp/schools/{id}', [\App\Http\Controllers\Api\CustomerMvpController::class, 'updateSchool']);
    Route::get('/{customerId}/mvp/companies/{id}', [\App\Http\Controllers\Api\CustomerMvpController::class, 'showCompany']);
    Route::put('/{customerId}/mvp/companies/{id}', [\App\Http\Controllers\Api\CustomerMvpController::class, 'updateCompany']);
    Route::get('/{customerId}/mvp/participants/{type}/{id}', [\App\Http\Controllers\Api\CustomerMvpController::class, 'showParticipant']);
    Route::put('/{customerId}/mvp/participants/{type}/{id}', [\App\Http\Controllers\Api\CustomerMvpController::class, 'updateParticipant']);
    Route::get('/{customerId}/mvp/schedule/activity-logs', [\App\Http\Controllers\Api\CustomerMvpController::class, 'scheduleActivityLogs']);
    Route::get('/{customerId}/pharmacies/{pharmacyId}', [\App\Http\Controllers\Api\PharmacyInvestigationController::class, 'getPharmacy']);
    Route::get('/{customerId}/pharmacies/{pharmacyId}/export/{type}', [\App\Http\Controllers\Api\PharmacyInvestigationController::class, 'exportPharmacy']);
    Route::get('/{customerId}/staff/{userId}', [\App\Http\Controllers\Api\PharmacyInvestigationController::class, 'getStaff']);
    Route::get('/{id}', [\App\Http\Controllers\Api\CustomerController::class, 'getCustomerData']);
});

Route::middleware(['auth:hq'])->prefix('api/support')->group(function () {
    Route::get('/search', [\App\Http\Controllers\Api\SupportSearchController::class, 'search']);
});

// Customer permission routes
Route::prefix('api/customer-permissions')->group(function () {
    Route::post('/access-change', [\App\Http\Controllers\Api\CustomerPermissionController::class, 'assignAllPermissionsToCustomer']);
});

// Rx Users API routes
Route::prefix('api/rx-users')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\RxUserController::class, 'getRxUsersData']);
    Route::get('/pharmacies/active', [\App\Http\Controllers\Api\RxUserController::class, 'getActivePharmacies']);
    Route::get('/{id}', [\App\Http\Controllers\Api\RxUserController::class, 'getRxUserData']);
    Route::put('/{id}', [\App\Http\Controllers\Api\RxUserController::class, 'updateRxUser']);
    Route::get('/{id}/orders', [\App\Http\Controllers\Api\RxUserController::class, 'getRxUserOrders']);
    Route::get('/{id}/bookings', [\App\Http\Controllers\Api\RxUserController::class, 'getRxUserBookings']);
    Route::get('/{id}/stats', [\App\Http\Controllers\Api\RxUserController::class, 'getRxUserStats']);
    Route::get('/{id}/medications', [\App\Http\Controllers\Api\RxUserController::class, 'getRxUserMedications']);
    Route::get('/{id}/dosage-reminders', [\App\Http\Controllers\Api\RxUserController::class, 'getRxUserDosageReminders']);
    Route::get('/{id}/timeline', [\App\Http\Controllers\Api\RxUserController::class, 'getRxUserTimeline']);
    Route::get('/orders/{orderId}/prescription-image', [\App\Http\Controllers\Api\RxUserController::class, 'getOrderPrescriptionImage']);
    Route::get('/orders/{orderId}', [\App\Http\Controllers\Api\RxUserController::class, 'getOrderDetails']);
    Route::get('/bookings/{bookingId}', [\App\Http\Controllers\Api\RxUserController::class, 'getBookingDetails']);
});

Route::middleware(['auth:hq'])->prefix('api/rx-users')->group(function () {
    Route::get('/{id}/delete-preview', [\App\Http\Controllers\Api\RxUserController::class, 'deletePreview'])
        ->name('api.rx-users.delete-preview');
    Route::delete('/{id}', [\App\Http\Controllers\Api\RxUserController::class, 'destroy'])
        ->name('api.rx-users.destroy');
});

// Announcement API route (for taskgo-rx to fetch announcements)
Route::get('/api/announcements', [\App\Http\Controllers\Admin\AnnouncementController::class, 'getAnnouncement']);
Route::get('/rx-users/email-change/verify/{id}/{token}', [\App\Http\Controllers\Api\RxUserController::class, 'verifyPendingEmailChange'])
    ->name('rx-users.email-change.verify');

Route::middleware(['auth:hq'])->prefix('api/sop-catalog')->group(function () {
    Route::get('/', [SopCatalogController::class, 'list']);
    Route::post('/', [SopCatalogController::class, 'store']);
    Route::get('/{id}/document', [SopCatalogController::class, 'viewDocument']);
    Route::get('/{id}/download', [SopCatalogController::class, 'downloadDocument']);
    Route::delete('/{id}', [SopCatalogController::class, 'destroy']);
});

// Root route - redirect based on authentication status
Route::get('/', function () {
    if (Auth::guard('hq')->check()) {
        return redirect('/admin/dashboard');
    }
    return redirect('/login');
})->name('root');

// Authentication routes
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Two-factor authentication routes
Route::get('2fa', [LoginController::class, 'show2faForm'])->name('2fa.form');
Route::post('2fa', [LoginController::class, 'verify2fa'])->name('2fa.verify');

// Protected admin routes
Route::middleware(['auth:hq'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [RoutingController::class, 'index'])->name('admin.dashboard');
    Route::get('/customers', function() {
        return view('customers');
    })->name('admin.customers');
    
    // Announcement routes
    Route::get('/announcements', [\App\Http\Controllers\Admin\AnnouncementController::class, 'index'])->name('admin.announcements');
    Route::put('/announcements', [\App\Http\Controllers\Admin\AnnouncementController::class, 'update'])->name('admin.announcements.update');

    Route::get('/sop-catalog', [SopCatalogController::class, 'index'])->name('admin.sop-catalog');
    Route::get('/ccs-form-templates', [CcsFormTemplatesController::class, 'index'])->name('admin.ccs-form-templates');
    Route::post('/ccs-form-templates/download-selected', [CcsFormTemplatesController::class, 'downloadSelected'])
        ->name('admin.ccs-form-templates.download-selected');
    Route::get('/ccs-form-templates/{key}/download', [CcsFormTemplatesController::class, 'download'])
        ->name('admin.ccs-form-templates.download');
    Route::get('/support', [SupportTicketController::class, 'index'])->name('admin.support.index');
    Route::get('/support/attachments/{attachment}', [SupportTicketController::class, 'attachment'])->name('admin.support.attachments');
    Route::get('/support/{ticket}', [SupportTicketController::class, 'show'])->name('admin.support.show');
    Route::put('/support/{ticket}', [SupportTicketController::class, 'update'])->name('admin.support.update');
    Route::post('/support/{ticket}/assign', [SupportTicketController::class, 'assignToMe'])->name('admin.support.assign');
    Route::post('/support/{ticket}/replies', [SupportTicketController::class, 'reply'])->name('admin.support.reply');
    
    Route::get('/customers/active', function() {
        return view('customers', ['status' => 'active']);
    })->name('admin.customers.active');
    
    Route::get('/customers/inactive', function() {
        return view('customers', ['status' => 'inactive']);
    })->name('admin.customers.inactive');
    
    Route::get('/customers/frozen', function() {
        return view('customers', ['status' => 'frozen']);
    })->name('admin.customers.frozen');
    
    Route::get('/customers/archived', function() {
        return view('customers', ['status' => 'archived']);
    })->name('admin.customers.archived');

    Route::get('/customers/{customerId}/pharmacies/{pharmacyId}', function ($customerId, $pharmacyId) {
        return view('pharmacy-view', compact('customerId', 'pharmacyId'));
    })->name('admin.pharmacy.view');

    Route::get('/customers/{customerId}/staff/{userId}', function ($customerId, $userId) {
        return view('staff-view', compact('customerId', 'userId'));
    })->name('admin.staff.view');

    Route::get('/customers/{customerId}/mvp', function ($customerId) {
        abort_unless((bool) config('features.customer_mvp', false), 404);

        return view('customer-mvp', compact('customerId'));
    })->name('admin.customer.mvp');

    Route::get('/customers/{customerId}/mvp/schedule/activity-logs', function ($customerId) {
        abort_unless((bool) config('features.customer_mvp', false), 404);

        return view('customer-mvp-schedule-activity-logs', compact('customerId'));
    })->name('admin.customer.mvp.schedule.activity-logs');

    Route::get('/customers/{customerId}/mvp/schools/{orgId}', function ($customerId, $orgId) {
        abort_unless((bool) config('features.customer_mvp', false), 404);

        return view('customer-mvp-org', [
            'customerId' => $customerId,
            'orgKind' => 'school',
            'orgId' => $orgId,
        ]);
    })->name('admin.customer.mvp.school');

    Route::get('/customers/{customerId}/mvp/companies/{orgId}', function ($customerId, $orgId) {
        abort_unless((bool) config('features.customer_mvp', false), 404);

        return view('customer-mvp-org', [
            'customerId' => $customerId,
            'orgKind' => 'company',
            'orgId' => $orgId,
        ]);
    })->name('admin.customer.mvp.company');

    Route::get('/customers/{customerId}/mvp/schools/{entityId}/edit', function ($customerId, $entityId) {
        abort_unless((bool) config('features.customer_mvp', false), 404);

        return view('customer-mvp-edit', [
            'customerId' => $customerId,
            'entityKind' => 'school',
            'entityType' => null,
            'entityId' => $entityId,
        ]);
    })->name('admin.customer.mvp.school.edit');

    Route::get('/customers/{customerId}/mvp/companies/{entityId}/edit', function ($customerId, $entityId) {
        abort_unless((bool) config('features.customer_mvp', false), 404);

        return view('customer-mvp-edit', [
            'customerId' => $customerId,
            'entityKind' => 'company',
            'entityType' => null,
            'entityId' => $entityId,
        ]);
    })->name('admin.customer.mvp.company.edit');

    Route::get('/customers/{customerId}/mvp/participants/{entityType}/{entityId}/edit', function ($customerId, $entityType, $entityId) {
        abort_unless((bool) config('features.customer_mvp', false), 404);

        return view('customer-mvp-edit', [
            'customerId' => $customerId,
            'entityKind' => 'participant',
            'entityType' => $entityType,
            'entityId' => $entityId,
        ]);
    })->name('admin.customer.mvp.participant.edit');
    
    Route::get('/customers/{id}', function($id) {
        return view('customer-view', compact('id'));
    })->name('admin.customer.view');
    
    Route::get('/rx-users', function() {
        return view('rx-users');
    })->name('admin.rx-users');
    
    Route::get('/rx-users/{id}/edit', function($id) {
        return view('rx-user-edit', compact('id'));
    })->name('admin.rx-user.edit');

    Route::get('/rx-users/{id}', function($id) {
        return view('rx-user-view', compact('id'));
    })->name('admin.rx-user.view');

    Route::get('/system-settings', [SystemSettingsController::class, 'index'])->name('admin.system-settings');
    Route::post('/system-settings', [SystemSettingsController::class, 'update'])->name('admin.system-settings.update');

    Route::get('/corporate-registrations', [CorporateRegistrationsController::class, 'index'])->name('admin.corporate-registrations');
    Route::post('/corporate-registrations/{id}/approve', [CorporateRegistrationsController::class, 'approve'])->name('admin.corporate-registrations.approve');

    Route::get('/disposable-email-audit-logs', [DisposableEmailAuditLogsController::class, 'index'])
        ->name('admin.disposable-email-audit-logs');

    Route::get('/patient-auth-events', [PatientAuthEventsController::class, 'index'])
        ->name('admin.patient-auth-events');

    Route::get('/crm-auth-events', [CrmAuthEventsController::class, 'index'])
        ->name('admin.crm-auth-events');

    Route::get('/credit-usage-logs', [CreditUsageLogsController::class, 'index'])
        ->name('admin.credit-usage-logs');

    Route::get('/support-view-sessions', [SupportViewSessionsController::class, 'index'])
        ->name('admin.support-view-sessions');

    Route::get('/platform-insights', [PlatformInsightsController::class, 'index'])
        ->name('admin.platform-insights');
    Route::get('/platform-insights/medication-orders', [PlatformInsightsController::class, 'medicationOrders'])
        ->name('admin.platform-insights.medication-orders');
});

// Protected dynamic routes for new UI pages (fallback)
Route::middleware(['auth:hq'])->group(function () {
    Route::get('{first}/{second}/{third}', [RoutingController::class, 'thirdLevel'])->name('third');
    Route::get('{first}/{second}', [RoutingController::class, 'secondLevel'])->name('second');
    Route::get('{any}', [RoutingController::class, 'root'])->name('any');
});
