<?php

use App\Http\Controllers\Admin\HotelController;
use App\Http\Controllers\Admin\ImpersonationController;
use App\Http\Controllers\Admin\IntegrationController as AdminIntegrationController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\PublicBookingController;
use App\Http\Controllers\Hotel\AccountsController;
use App\Http\Controllers\Hotel\BarController;
use App\Http\Controllers\Hotel\BookingEngineController;
use App\Http\Controllers\Hotel\DepartmentProcurementController;
use App\Http\Controllers\Hotel\PosController;
use App\Http\Controllers\Hotel\ReceptionController;
use App\Http\Controllers\Hotel\DepartmentStoresController;
use App\Http\Controllers\Hotel\StoresController;
use App\Http\Controllers\Hotel\DepartmentHubController;
use App\Http\Controllers\Hotel\GuestServiceRequestController;
use App\Http\Controllers\Hotel\LostFoundController;
use App\Http\Controllers\Hotel\MaintenanceHkController;
use App\Http\Controllers\Hotel\AnalyticsController;
use App\Http\Controllers\Hotel\BranchController;
use App\Http\Controllers\Hotel\RoomController;
use App\Http\Controllers\Webhooks\CmReservationController;
use App\Http\Controllers\Webhooks\SecurityDeviceController as SecurityDeviceWebhookController;
use App\Http\Controllers\Hotel\Security\AccessController as SecurityAccessController;
use App\Http\Controllers\Hotel\Security\AlertController as SecurityAlertController;
use App\Http\Controllers\Hotel\Security\DashboardController as SecurityDashboardController;
use App\Http\Controllers\Hotel\Security\DeviceController as SecurityDeviceController;
use App\Http\Controllers\Hotel\Security\IncidentController as SecurityIncidentController;
use App\Http\Controllers\Hotel\Security\LostFoundController as SecurityLostFoundController;
use App\Http\Controllers\Hotel\Security\PatrolController as SecurityPatrolController;
use App\Http\Controllers\Hotel\Security\PersonnelController as SecurityPersonnelController;
use App\Http\Controllers\Hotel\Security\ReportController as SecurityReportController;
use App\Http\Controllers\Hotel\Security\ShiftController as SecurityShiftController;
use App\Http\Controllers\Hotel\Security\VisitorController as SecurityVisitorController;
use App\Http\Controllers\Hotel\ChannelManager\BulkUpdateController;
use App\Http\Controllers\Hotel\ChannelManager\LiveBookingsController;
use App\Http\Controllers\Hotel\ChannelManager\MessagesController;
use App\Http\Controllers\Hotel\ChannelManager\OtaCommissionController;
use App\Http\Controllers\Hotel\ChannelManager\OtaContentController;
use App\Http\Controllers\Hotel\ChannelManager\OtaMappingController;
use App\Http\Controllers\Hotel\ChannelManager\ReviewsController;
use App\Http\Controllers\Hotel\ChannelManager\UpdateRatesController;
use App\Http\Controllers\Hotel\ChannelManager\UpdateRoomsController;
use App\Http\Controllers\Hotel\IntegrationController;
use App\Http\Controllers\Hotel\HrController;
use App\Http\Controllers\Hotel\AccessSecurityController;
use App\Http\Controllers\Hotel\RoleAssignmentController;
use App\Http\Controllers\Hotel\RoleController;
use App\Http\Controllers\Hotel\RoleMatrixController;
use App\Http\Controllers\Hotel\StaffController;
use App\Http\Controllers\Hotel\StaffInvitationController;
use App\Http\Controllers\Hotel\SaasInvoiceController;
use App\Http\Controllers\Hotel\SettingsController;
use App\Http\Controllers\Hotel\CheckInController;
use App\Http\Controllers\Hotel\CheckOutController;
use App\Http\Controllers\Hotel\NightAuditController;
use App\Http\Controllers\Hotel\CashierShiftController;
use App\Http\Controllers\Hotel\CityLedgerController;
use App\Http\Controllers\Hotel\LaundryController;
use App\Http\Controllers\Hotel\SwimmingController;
use App\Http\Controllers\Hotel\ConferenceController;
use App\Http\Controllers\Hotel\CompanyController;
use App\Http\Controllers\Hotel\ExpenseController;
use App\Http\Controllers\Hotel\Ops\OpsApprovalController;
use App\Http\Controllers\Hotel\Ops\OpsNotificationController;
use App\Http\Controllers\Hotel\Ops\OpsTaskController;
use App\Http\Controllers\Hotel\KitchenDisplayController;
use App\Http\Controllers\Hotel\CrmLeadController;
use App\Http\Controllers\Hotel\LinenBatchController;
use App\Http\Controllers\Hotel\ItTicketController;
use App\Http\Controllers\Hotel\GuestController;
use App\Http\Controllers\Hotel\AuditLogController;
use App\Http\Controllers\Hotel\LogController;
use App\Http\Controllers\Hotel\PaymentGatewayController;
use App\Http\Controllers\Hotel\PmsServiceController;
use App\Http\Controllers\Hotel\ReportController;
use App\Http\Controllers\Hotel\ReservationController;
use App\Http\Controllers\Hotel\SalesController;
use App\Http\Controllers\Hotel\RoomViewController;
use App\Http\Controllers\Hotel\StayViewController;
use App\Http\Controllers\HotelDashboardController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::post('/locale/{locale}', [LocaleController::class, 'update'])
    ->where('locale', '[a-z]{2}')
    ->name('locale.update');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login');

    Route::get('/forgot-password', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'store'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reset-password/{token}', [\App\Http\Controllers\Auth\ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\Auth\ResetPasswordController::class, 'store'])->middleware('throttle:password-reset')->name('password.update');

    Route::get('/two-factor-challenge', [\App\Http\Controllers\Auth\TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [\App\Http\Controllers\Auth\TwoFactorChallengeController::class, 'store'])->middleware('throttle:two-factor')->name('two-factor.verify');
    Route::post('/two-factor-challenge/resend', [\App\Http\Controllers\Auth\TwoFactorChallengeController::class, 'resend'])->middleware('throttle:two-factor')->name('two-factor.resend');
});

Route::post('/webhooks/cm/reservations', CmReservationController::class)->name('webhooks.cm.reservations');
Route::post('/webhooks/security/devices/{publicId}', SecurityDeviceWebhookController::class)
    ->middleware('throttle:60,1')
    ->name('webhooks.security.devices');

Route::get('/media/{path}', [MediaController::class, 'show'])
    ->where('path', '.*')
    ->withoutMiddleware([
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
    ])
    ->name('media.show');

Route::get('/book/{slug}', [PublicBookingController::class, 'show'])->name('book.show');
Route::post('/book/{slug}', [PublicBookingController::class, 'store'])->name('book.store');
Route::post('/book/{slug}/coupon-preview', [PublicBookingController::class, 'previewCoupon'])
    ->middleware('throttle:30,1')
    ->name('book.coupon-preview');
Route::get('/book/{slug}/confirmation/{booking}', [PublicBookingController::class, 'confirmation'])->name('book.confirmation');

foreach ([
    ['path' => 'bar', 'name' => 'hotel.bar', 'workflow' => 'bar'],
    ['path' => 'maintenance-hk', 'name' => 'hotel.maintenance-hk', 'workflow' => 'hk'],
    ['path' => 'laundry', 'name' => 'hotel.laundry', 'workflow' => 'laundry'],
    ['path' => 'reception', 'name' => 'hotel.reception', 'workflow' => 'reception'],
] as $procSigned) {
    Route::get('/hotel/'.$procSigned['path'].'/purchase-lists/{purchaseList}/shared', [DepartmentProcurementController::class, 'sharedPurchaseList'])
        ->middleware('signed')
        ->defaults('procurement_workflow', $procSigned['workflow'])
        ->name($procSigned['name'].'.purchase-lists.shared');
    Route::post('/hotel/'.$procSigned['path'].'/purchase-lists/{purchaseList}/shared', [DepartmentProcurementController::class, 'submitSharedPurchaseList'])
        ->middleware('signed')
        ->defaults('procurement_workflow', $procSigned['workflow'])
        ->name($procSigned['name'].'.purchase-lists.shared.submit');
}

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::post('/stop-impersonating', [ImpersonationController::class, 'stopImpersonating'])->name('stop-impersonating');
    Route::get('/welcome', [\App\Http\Controllers\Auth\WelcomeController::class, 'show'])->name('welcome');

    Route::get('/search/suggest', [SearchController::class, 'suggest'])->name('search.suggest');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');
});

Route::get('/', [\App\Http\Controllers\LandingController::class, 'index'])->name('home');
Route::post('/request-demo', [\App\Http\Controllers\LandingController::class, 'requestDemo'])
    ->middleware('throttle:6,1')
    ->name('landing.demo');

Route::middleware(['auth', 'account.active', 'hotel.user', 'hotel.access', 'hotel.subscription'])->group(function () {
    Route::get('/sales/create', [SalesController::class, 'create'])->name('sales.create');
});

Route::middleware(['auth', 'account.active', 'hotel.user', 'hotel.access', 'hotel.subscription'])->prefix('hotel')->name('hotel.')->group(function () {
    Route::get('/dashboard', [HotelDashboardController::class, 'index'])
        ->middleware('hotel.permission:dashboard.view|pms.view')
        ->name('dashboard');

    Route::put('/integrations/booking-engine', [IntegrationController::class, 'updateBookingEngine'])
        ->middleware(['plan.feature:booking_engine_website', 'hotel.permission:booking_engine.manage'])
        ->name('integrations.booking-engine');

    Route::middleware(['plan.feature:booking_engine_website', 'hotel.permission:booking_engine.view|booking_engine.manage'])->prefix('booking-engine')->name('booking-engine.')->group(function () {
        Route::get('/live-link', [BookingEngineController::class, 'liveLink'])->name('live-link');
        Route::get('/coupons', [BookingEngineController::class, 'coupons'])
            ->middleware('plan.capability:be.coupons')
            ->name('coupons');
        Route::get('/photos', [BookingEngineController::class, 'photos'])->name('photos');
        Route::get('/website-config', [BookingEngineController::class, 'websiteConfig'])->name('website-config');
    });

    Route::middleware(['plan.feature:booking_engine_website', 'hotel.permission:booking_engine.manage'])->prefix('booking-engine')->name('booking-engine.')->group(function () {
        Route::put('/live-link', [BookingEngineController::class, 'updateLiveLink'])->name('live-link.update');
        Route::post('/coupons', [BookingEngineController::class, 'storeCoupon'])
            ->middleware('plan.capability:be.coupons')
            ->name('coupons.store');
        Route::put('/coupons/{coupon}', [BookingEngineController::class, 'updateCoupon'])
            ->middleware('plan.capability:be.coupons')
            ->name('coupons.update');
        Route::delete('/coupons/{coupon}', [BookingEngineController::class, 'destroyCoupon'])
            ->middleware('plan.capability:be.coupons')
            ->name('coupons.destroy');
        Route::post('/photos/{room}', [BookingEngineController::class, 'uploadPhotos'])->name('photos.upload');
        Route::post('/photos/{room}/{photo}/primary', [BookingEngineController::class, 'makePrimaryPhoto'])->name('photos.primary');
        Route::delete('/photos/{room}/{photo}', [BookingEngineController::class, 'destroyPhoto'])->name('photos.destroy');
    });

    Route::get('/settings', [SettingsController::class, 'index'])->middleware('hotel.permission:settings.view|settings.manage')->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->middleware('hotel.permission:settings.manage')->name('settings.update');
    Route::post('/settings/whatsapp/connect', [SettingsController::class, 'connectWhatsapp'])->middleware('hotel.permission:settings.manage')->name('settings.whatsapp.connect');
    Route::post('/settings/whatsapp/disconnect', [SettingsController::class, 'disconnectWhatsapp'])->middleware('hotel.permission:settings.manage')->name('settings.whatsapp.disconnect');
    Route::get('/logs', [LogController::class, 'index'])->middleware('hotel.permission:audit.view|pms.view|channel_manager.view|settings.view')->name('logs.index');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->middleware('hotel.permission:audit.view|settings.view|settings.manage')->name('audit-logs.index');
    Route::get('/audit-logs/export', [AuditLogController::class, 'export'])->middleware('hotel.permission:audit.view|settings.view|settings.manage')->name('audit-logs.export');

    Route::middleware('hotel.permission:invoices.view')->group(function () {
        Route::get('/invoices', [SaasInvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/{invoice}', [SaasInvoiceController::class, 'show'])->name('invoices.show');
        Route::get('/invoices/{invoice}/print', [SaasInvoiceController::class, 'print'])->name('invoices.print');
    });

    Route::middleware('hotel.permission:settings.view|settings.manage')->group(function () {
        Route::resource('rooms', RoomController::class)->except(['show']);
    });

    Route::middleware([
        'plan.feature:property_management_system',
        'hotel.permission:pms.view|pms.manage|pms.reservations|pms.checkin|pms.checkout|pms.payments|pms.folio|pms.night_audit|pms.cashier_shift|pms.city_ledger',
    ])->group(function () {
        Route::get('/stay-view', [StayViewController::class, 'index'])->name('stay-view');
        Route::post('/stay-view/sync', [StayViewController::class, 'sync'])->name('stay-view.sync');
        Route::post('/stay-view/sample-bookings', [StayViewController::class, 'seedSampleBookings'])->name('stay-view.sample-bookings');
        Route::delete('/stay-view/sample-bookings', [StayViewController::class, 'clearSampleBookings'])->name('stay-view.sample-bookings.clear');
        Route::get('/room-view', [RoomViewController::class, 'index'])->name('room-view');
        Route::post('/room-view/sync', [RoomViewController::class, 'sync'])->name('room-view.sync');
        Route::post('/room-view/{unit}/mark-clean', [RoomViewController::class, 'markClean'])->name('room-view.mark-clean');
        Route::post('/room-view/{unit}/mark-available', [RoomViewController::class, 'markAvailable'])->name('room-view.mark-available');

        Route::middleware('hotel.permission:pms.checkin|pms.manage')->group(function () {
            Route::get('/check-in', [CheckInController::class, 'index'])->name('check-in.index');
            Route::get('/check-in/{reservation}/units', [CheckInController::class, 'availableUnits'])->name('check-in.units');
            Route::post('/check-in/{reservation}/assign', [CheckInController::class, 'assign'])->name('check-in.assign');
            Route::post('/check-in/{reservation}/check-in', [CheckInController::class, 'checkIn'])->name('check-in.check-in');
        });

        Route::middleware('hotel.permission:pms.checkout|pms.payments|pms.manage|pms.view')->group(function () {
            Route::get('/check-out', [CheckOutController::class, 'index'])->name('check-out.index');
            Route::get('/check-out/{reservation}/stay', [CheckOutController::class, 'stay'])->name('check-out.stay');
            Route::get('/check-out/{reservation}/stay/print', [CheckOutController::class, 'printStay'])->name('check-out.stay.print');
        });
        Route::post('/check-out/{reservation}/pay', [CheckOutController::class, 'pay'])
            ->middleware('hotel.permission:pms.payments|pms.manage')
            ->name('check-out.pay');
        Route::post('/check-out/{reservation}/send-link', [CheckOutController::class, 'sendLink'])
            ->middleware('hotel.permission:pms.payments|pms.manage')
            ->name('check-out.send-link');
        Route::post('/check-out/{reservation}', [CheckOutController::class, 'process'])
            ->middleware('hotel.permission:pms.checkout|pms.manage')
            ->name('check-out.process');

        Route::middleware(['plan.capability:pms.night_audit', 'hotel.permission:pms.night_audit|pms.manage|reports.view'])->group(function () {
            Route::get('/night-audit', [NightAuditController::class, 'index'])->name('night-audit.index');
            Route::post('/night-audit/mark-no-shows', [NightAuditController::class, 'markNoShows'])
                ->middleware('hotel.permission:pms.night_audit|pms.manage')
                ->name('night-audit.mark-no-shows');
            Route::post('/night-audit/close', [NightAuditController::class, 'close'])
                ->middleware('hotel.permission:pms.night_audit|pms.manage')
                ->name('night-audit.close');
        });

        Route::middleware(['plan.capability:pms.shift_handover', 'hotel.permission:pms.cashier_shift|pms.manage'])->group(function () {
            Route::get('/cashier-shifts', [CashierShiftController::class, 'index'])->name('cashier-shifts.index');
            Route::post('/cashier-shifts/open', [CashierShiftController::class, 'open'])->name('cashier-shifts.open');
            Route::post('/cashier-shifts/close', [CashierShiftController::class, 'close'])->name('cashier-shifts.close');
        });

        Route::middleware(['plan.capability:pms.city_ledger', 'hotel.permission:pms.city_ledger|pms.manage|pms.view'])->group(function () {
            Route::get('/city-ledger', [CityLedgerController::class, 'index'])->name('city-ledger.index');
            Route::post('/city-ledger/payments', [CityLedgerController::class, 'storePayment'])
                ->middleware('hotel.permission:pms.city_ledger|pms.manage')
                ->name('city-ledger.payments.store');
        });

        Route::middleware('hotel.permission:dashboard.view|ops.tasks.view|ops.tasks.manage')->group(function () {
            Route::get('/ops/notifications', [OpsNotificationController::class, 'index'])->name('ops.notifications.index');
            Route::post('/ops/notifications/{opsNotification}/read', [OpsNotificationController::class, 'markRead'])
                ->name('ops.notifications.read');
            Route::post('/ops/notifications/read-all', [OpsNotificationController::class, 'markAllRead'])
                ->name('ops.notifications.read-all');
        });

        Route::middleware('hotel.permission:ops.tasks.view|ops.tasks.manage')->group(function () {
            Route::get('/ops/tasks', [OpsTaskController::class, 'index'])->name('ops.tasks.index');
            Route::post('/ops/tasks', [OpsTaskController::class, 'store'])
                ->middleware('hotel.permission:ops.tasks.manage')
                ->name('ops.tasks.store');
            Route::post('/ops/tasks/{opsTask}/assign', [OpsTaskController::class, 'assign'])
                ->middleware('hotel.permission:ops.tasks.manage')
                ->name('ops.tasks.assign');
            Route::post('/ops/tasks/{opsTask}/complete', [OpsTaskController::class, 'complete'])
                ->middleware('hotel.permission:ops.tasks.manage')
                ->name('ops.tasks.complete');
        });

        Route::middleware('hotel.permission:ops.approvals.view|ops.approvals.manage')->group(function () {
            Route::get('/ops/approvals', [OpsApprovalController::class, 'index'])->name('ops.approvals.index');
            Route::post('/ops/approvals/{opsApproval}/approve', [OpsApprovalController::class, 'approve'])
                ->middleware('hotel.permission:ops.approvals.manage')
                ->name('ops.approvals.approve');
            Route::post('/ops/approvals/{opsApproval}/reject', [OpsApprovalController::class, 'reject'])
                ->middleware('hotel.permission:ops.approvals.manage')
                ->name('ops.approvals.reject');
        });

        Route::middleware('hotel.permission:pms.guest_services|pms.manage|pms.view')->group(function () {
            Route::get('/guest-services', [GuestServiceRequestController::class, 'index'])->name('guest-services.index');
            Route::post('/guest-services', [GuestServiceRequestController::class, 'store'])
                ->middleware('hotel.permission:pms.guest_services|pms.manage')
                ->name('guest-services.store');
            Route::post('/guest-services/{guestServiceRequest}/assign', [GuestServiceRequestController::class, 'assign'])
                ->middleware('hotel.permission:pms.guest_services|pms.manage')
                ->name('guest-services.assign');
            Route::post('/guest-services/{guestServiceRequest}/complete', [GuestServiceRequestController::class, 'complete'])
                ->middleware('hotel.permission:pms.guest_services|pms.manage')
                ->name('guest-services.complete');
        });

        Route::middleware('hotel.permission:departments.view|dashboard.view|hr.view|hr.manage|staff.view|staff.manage|security.view|it.tickets.view')->group(function () {
            Route::get('/departments', [DepartmentHubController::class, 'index'])->name('departments.index');
            Route::post('/departments', [DepartmentHubController::class, 'store'])
                ->middleware('hotel.permission:hr.manage|staff.manage')
                ->name('departments.store');
            Route::post('/departments/seed-templates', [DepartmentHubController::class, 'seedTemplates'])
                ->middleware('hotel.permission:hr.manage|staff.manage')
                ->name('departments.seed-templates');
            Route::get('/departments/{department}', [DepartmentHubController::class, 'show'])->name('departments.show');
            Route::put('/departments/{department}', [DepartmentHubController::class, 'update'])
                ->middleware('hotel.permission:hr.manage|staff.manage')
                ->name('departments.update');
            Route::delete('/departments/{department}', [DepartmentHubController::class, 'destroy'])
                ->middleware('hotel.permission:hr.manage|staff.manage')
                ->name('departments.destroy');
            Route::post('/departments/{department}/manager', [DepartmentHubController::class, 'updateManager'])
                ->middleware('hotel.permission:hr.manage|staff.manage')
                ->name('departments.manager');
            Route::post('/departments/{department}/staff', [DepartmentHubController::class, 'syncStaff'])
                ->middleware('hotel.permission:hr.manage|staff.manage')
                ->name('departments.staff');
        });

        Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
        Route::middleware('hotel.permission:pms.reservations|pms.manage')->group(function () {
            Route::get('/reservations/create', [ReservationController::class, 'create'])->name('reservations.create');
            Route::get('/reservations/group-booking', [ReservationController::class, 'createGroup'])->name('reservations.group-booking');
            Route::post('/reservations/group-booking', [ReservationController::class, 'storeGroup'])->name('reservations.group-booking.store');
            Route::post('/reservations/group-booking/check-availability', [ReservationController::class, 'checkGroupAvailability'])->name('reservations.group-booking.check-availability');
            Route::get('/reservations/multi-booking', [ReservationController::class, 'createMulti'])->name('reservations.multi-booking');
            Route::post('/reservations/multi-booking', [ReservationController::class, 'storeMulti'])->name('reservations.multi-booking.store');
            Route::post('/reservations/multi-booking/check-availability', [ReservationController::class, 'checkMultiAvailability'])->name('reservations.multi-booking.check-availability');
            Route::get('/reservations/complimentary', [ReservationController::class, 'createComplimentary'])->name('reservations.complimentary');
            Route::post('/reservations/complimentary', [ReservationController::class, 'storeComplimentary'])->name('reservations.complimentary.store');
            Route::post('/reservations/complimentary/check-availability', [ReservationController::class, 'checkComplimentaryAvailability'])->name('reservations.complimentary.check-availability');
            Route::get('/reservations/company-booking', [ReservationController::class, 'createCompany'])->name('reservations.company-booking');
            Route::post('/reservations/company-booking', [ReservationController::class, 'storeCompany'])->name('reservations.company-booking.store');
            Route::post('/reservations/company-booking/check-availability', [ReservationController::class, 'checkCompanyAvailability'])->name('reservations.company-booking.check-availability');
            Route::get('/reservations/guests/search', [ReservationController::class, 'searchGuests'])->name('reservations.guests.search');
            Route::post('/reservations', [ReservationController::class, 'store'])->name('reservations.store');
            Route::post('/reservations/sync', [ReservationController::class, 'sync'])->name('reservations.sync');
            Route::get('/reservations/export', [ReservationController::class, 'export'])->name('reservations.export');
            Route::get('/reservations/{reservation}/stay-preview', [ReservationController::class, 'previewStayChange'])->name('reservations.stay-preview');
            Route::post('/reservations/{reservation}/stay', [ReservationController::class, 'updateStay'])->name('reservations.update-stay');
            Route::post('/reservations/{reservation}/send-invoice', [ReservationController::class, 'sendInvoice'])->name('reservations.send-invoice');
        });
        Route::post('/reservations/{reservation}/service-charges', [ReservationController::class, 'storeServiceCharge'])
            ->middleware('hotel.permission:pms.folio|pms.manage')
            ->name('reservations.service-charges.store');
        Route::get('/reservations/{reservation}', [ReservationController::class, 'show'])->name('reservations.show');
        Route::get('/services', [PmsServiceController::class, 'index'])->name('services.index');
        Route::post('/services', [PmsServiceController::class, 'store'])->name('services.store');
        Route::post('/services/from-template', [PmsServiceController::class, 'storeFromTemplate'])->name('services.from-template');
        Route::get('/services/{service}', [PmsServiceController::class, 'show'])->name('services.show');
        Route::put('/services/{service}/settings', [PmsServiceController::class, 'updateSettings'])->name('services.settings.update');
        Route::put('/services/{service}/laundry-prices', [PmsServiceController::class, 'updateLaundryPrices'])->name('services.laundry-prices.update');
        Route::put('/services/{service}/swimming-rates', [PmsServiceController::class, 'updateSwimmingRates'])->name('services.swimming-rates.update');
        Route::put('/services/{service}/conference-rates', [PmsServiceController::class, 'updateConferenceRates'])->name('services.conference-rates.update');
        Route::get('/laundry', [LaundryController::class, 'index'])->name('laundry.index');
        foreach ([
            ['prefix' => 'laundry', 'workflow' => 'laundry'],
        ] as $procRoute) {
            $wf = $procRoute['workflow'];
            $p = $procRoute['prefix'];
            Route::get("/{$p}/purchase-lists/create", [DepartmentProcurementController::class, 'createPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.create");
            Route::post("/{$p}/purchase-lists", [DepartmentProcurementController::class, 'storePurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.store");
            Route::get("/{$p}/purchase-lists/{purchaseList}/print", [DepartmentProcurementController::class, 'printPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.print");
            Route::get("/{$p}/purchase-lists/{purchaseList}/received", [DepartmentProcurementController::class, 'showReceivedPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.received.show");
            Route::get("/{$p}/purchase-lists/{purchaseList}/respond", [DepartmentProcurementController::class, 'respondPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.respond");
            Route::post("/{$p}/purchase-lists/{purchaseList}/respond", [DepartmentProcurementController::class, 'submitRespondPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.respond.submit");
            Route::get("/{$p}/purchase-lists/{purchaseList}/market", [DepartmentProcurementController::class, 'formMarketPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market.form");
            Route::post("/{$p}/purchase-lists/{purchaseList}/market-draft", [DepartmentProcurementController::class, 'saveMarketPurchaseDraft'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market-draft");
            Route::post("/{$p}/purchase-lists/{purchaseList}/market-complete", [DepartmentProcurementController::class, 'completeMarketPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market-complete");
            Route::get("/{$p}/purchase-lists/{purchaseList}/market-stock-receive", [DepartmentProcurementController::class, 'formMarketStockReceive'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market-stock-receive.form");
            Route::post("/{$p}/purchase-lists/{purchaseList}/market-stock-receive", [DepartmentProcurementController::class, 'postMarketStockReceive'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market-stock-receive");
            Route::get("/{$p}/purchase-lists/{purchaseList}/edit", [DepartmentProcurementController::class, 'editReturnedPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.edit");
            Route::post("/{$p}/purchase-lists/{purchaseList}/resubmit", [DepartmentProcurementController::class, 'resubmitReturnedPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.resubmit");
            Route::get("/{$p}/purchase-lists/{purchaseList}", [DepartmentProcurementController::class, 'showPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.show");
        }
        Route::get('/laundry/create', [LaundryController::class, 'create'])->name('laundry.create');
        Route::post('/laundry', [LaundryController::class, 'store'])->name('laundry.store');
        Route::get('/laundry/{order}/print', [LaundryController::class, 'print'])->name('laundry.print');
        Route::get('/laundry/{order}', [LaundryController::class, 'show'])->name('laundry.show');
        Route::post('/laundry/{order}/status', [LaundryController::class, 'updateStatus'])->name('laundry.update-status');
        Route::post('/laundry/{order}/post-folio', [LaundryController::class, 'postFolio'])->name('laundry.post-folio');

        Route::get('/swimming', [SwimmingController::class, 'index'])->name('swimming.index');
        Route::get('/swimming/create', [SwimmingController::class, 'create'])->name('swimming.create');
        Route::post('/swimming', [SwimmingController::class, 'store'])->name('swimming.store');
        Route::get('/swimming/{visit}/print', [SwimmingController::class, 'print'])->name('swimming.print');
        Route::get('/swimming/{visit}', [SwimmingController::class, 'show'])->name('swimming.show');
        Route::post('/swimming/{visit}/check-in', [SwimmingController::class, 'checkIn'])->name('swimming.check-in');
        Route::post('/swimming/{visit}/complete', [SwimmingController::class, 'complete'])->name('swimming.complete');
        Route::post('/swimming/{visit}/post-folio', [SwimmingController::class, 'postFolio'])->name('swimming.post-folio');

        Route::get('/conference', [ConferenceController::class, 'index'])->name('conference.index');
        Route::get('/conference/create', [ConferenceController::class, 'create'])->name('conference.create');
        Route::post('/conference', [ConferenceController::class, 'store'])->name('conference.store');
        Route::get('/conference/{booking}/print', [ConferenceController::class, 'print'])->name('conference.print');
        Route::get('/conference/{booking}', [ConferenceController::class, 'show'])->name('conference.show');
        Route::post('/conference/{booking}/post-folio', [ConferenceController::class, 'postFolio'])->name('conference.post-folio');

        Route::post('/services/{service}/packages', [PmsServiceController::class, 'storePackage'])->name('services.packages.store');
        Route::post('/services/{service}/packages/from-template', [PmsServiceController::class, 'storePackageFromTemplate'])->name('services.packages.from-template');
        Route::post('/services/{service}/packages/import-all', [PmsServiceController::class, 'importPackages'])->name('services.packages.import-all');
        Route::put('/services/{service}/packages/{package}', [PmsServiceController::class, 'updatePackage'])->name('services.packages.update');
        Route::delete('/services/{service}/packages/{package}', [PmsServiceController::class, 'destroyPackage'])->name('services.packages.destroy');
        Route::delete('/services/{service}', [PmsServiceController::class, 'destroy'])->name('services.destroy');
        Route::post('/services/{service}/categories', [PmsServiceController::class, 'storeCategory'])->name('services.categories.store');
        Route::post('/services/{service}/categories/from-template', [PmsServiceController::class, 'storeCategoryFromTemplate'])->name('services.categories.from-template');
        Route::post('/services/{service}/categories/import-all', [PmsServiceController::class, 'importCategories'])->name('services.categories.import-all');
        Route::put('/services/{service}/categories/{category}', [PmsServiceController::class, 'updateCategory'])->name('services.categories.update');
        Route::delete('/services/{service}/categories/{category}', [PmsServiceController::class, 'destroyCategory'])->name('services.categories.destroy');

        Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');
        Route::get('/companies/list', [CompanyController::class, 'list'])->name('companies.list');
        Route::get('/companies/create', [CompanyController::class, 'create'])->name('companies.create');
        Route::post('/companies', [CompanyController::class, 'store'])->name('companies.store');
        Route::post('/companies/upload', [CompanyController::class, 'upload'])->name('companies.upload');
        Route::get('/companies/template', [CompanyController::class, 'template'])->name('companies.template');
        Route::get('/guests', [GuestController::class, 'index'])->name('guests.index');
        Route::post('/guests/remove-duplicates', [GuestController::class, 'removeDuplicates'])->name('guests.remove-duplicates');
        Route::post('/guests/upload', [GuestController::class, 'upload'])->name('guests.upload');
        Route::get('/guests/template', [GuestController::class, 'template'])->name('guests.template');
        Route::get('/guests/export', [GuestController::class, 'export'])->name('guests.export');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/payment-gateway', [PaymentGatewayController::class, 'index'])->name('payment-gateway.index');
        Route::get('/payment-gateway/settlement', [PaymentGatewayController::class, 'settlement'])->name('payment-gateway.settlement');
        Route::get('/payment-gateway/invoices', [PaymentGatewayController::class, 'invoices'])->name('payment-gateway.invoices');
        Route::get('/payment-gateway/unsettled', [PaymentGatewayController::class, 'unsettled'])->name('payment-gateway.unsettled');
        Route::post('/payment-gateway/auto-links', [PaymentGatewayController::class, 'enableAutoLinks'])->name('payment-gateway.auto-links');
        Route::post('/payment-gateway/bank-details', [PaymentGatewayController::class, 'updateBankDetails'])->name('payment-gateway.bank-details');
        Route::post('/payment-gateway/send-link', [PaymentGatewayController::class, 'sendLink'])->name('payment-gateway.send-link');
    });

    Route::middleware(['plan.feature:housekeeping_maintenance_system', 'hotel.permission:hk.view|hk.manage|hk.dept_stock.view'])->group(function () {
        Route::get('/maintenance-hk', [MaintenanceHkController::class, 'index'])->name('maintenance-hk.index');
        Route::post('/maintenance-hk/hk/{task}/start', [MaintenanceHkController::class, 'startTask'])->name('maintenance-hk.hk.start');
        Route::post('/maintenance-hk/hk/{task}/complete', [MaintenanceHkController::class, 'completeTask'])->name('maintenance-hk.hk.complete');
        Route::post('/maintenance-hk/hk/{task}/inspect', [MaintenanceHkController::class, 'inspectTask'])
            ->middleware('hotel.permission:hk.inspect|hk.manage')
            ->name('maintenance-hk.hk.inspect');
        Route::post('/maintenance-hk/maintenance', [MaintenanceHkController::class, 'storeMaintenanceOrder'])->name('maintenance-hk.maintenance.store');
        Route::post('/maintenance-hk/maintenance/{order}', [MaintenanceHkController::class, 'updateMaintenanceOrder'])->name('maintenance-hk.maintenance.update');
        Route::post('/maintenance-hk/rooms/{unit}/status', [MaintenanceHkController::class, 'updateRoomStatus'])->name('maintenance-hk.rooms.status');
        Route::post('/maintenance-hk/store-requests', [MaintenanceHkController::class, 'storeStoreRequest'])->name('maintenance-hk.store-requests.store');
        Route::put('/maintenance-hk/store-requests/{indent}', [MaintenanceHkController::class, 'updateStoreRequest'])->name('maintenance-hk.store-requests.update');
        Route::delete('/maintenance-hk/store-requests/{indent}', [MaintenanceHkController::class, 'destroyStoreRequest'])->name('maintenance-hk.store-requests.destroy');
        Route::post('/maintenance-hk/store-requests/{indent}/receive', [MaintenanceHkController::class, 'receiveStoreRequest'])->name('maintenance-hk.store-requests.receive');
        Route::post('/maintenance-hk/consumptions', [MaintenanceHkController::class, 'storeConsumption'])->name('maintenance-hk.consumptions.store');
        Route::get('/maintenance-hk/consumptions/{consumption}', [MaintenanceHkController::class, 'showConsumption'])->name('maintenance-hk.consumptions.show');
        Route::get('/maintenance-hk/store-requests/{indent}', [MaintenanceHkController::class, 'showStoreRequest'])->name('maintenance-hk.store-requests.show');
        Route::post('/maintenance-hk/assets', [MaintenanceHkController::class, 'storeAsset'])
            ->middleware('hotel.permission:hk.assets.manage|hk.manage')
            ->name('maintenance-hk.assets.store');
        Route::post('/maintenance-hk/pm', [MaintenanceHkController::class, 'storePmSchedule'])
            ->middleware('hotel.permission:hk.pm.manage|hk.manage')
            ->name('maintenance-hk.pm.store');
        Route::post('/maintenance-hk/pm/{pmSchedule}/complete', [MaintenanceHkController::class, 'completePmSchedule'])
            ->middleware('hotel.permission:hk.pm.manage|hk.manage')
            ->name('maintenance-hk.pm.complete');
        foreach ([
            ['prefix' => 'maintenance-hk', 'workflow' => 'hk'],
        ] as $procRoute) {
            $wf = $procRoute['workflow'];
            $p = $procRoute['prefix'];
            Route::get("/{$p}/purchase-lists/create", [DepartmentProcurementController::class, 'createPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.create");
            Route::post("/{$p}/purchase-lists", [DepartmentProcurementController::class, 'storePurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.store");
            Route::get("/{$p}/purchase-lists/{purchaseList}/print", [DepartmentProcurementController::class, 'printPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.print");
            Route::get("/{$p}/purchase-lists/{purchaseList}/received", [DepartmentProcurementController::class, 'showReceivedPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.received.show");
            Route::get("/{$p}/purchase-lists/{purchaseList}/respond", [DepartmentProcurementController::class, 'respondPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.respond");
            Route::post("/{$p}/purchase-lists/{purchaseList}/respond", [DepartmentProcurementController::class, 'submitRespondPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.respond.submit");
            Route::get("/{$p}/purchase-lists/{purchaseList}/market", [DepartmentProcurementController::class, 'formMarketPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market.form");
            Route::post("/{$p}/purchase-lists/{purchaseList}/market-draft", [DepartmentProcurementController::class, 'saveMarketPurchaseDraft'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market-draft");
            Route::post("/{$p}/purchase-lists/{purchaseList}/market-complete", [DepartmentProcurementController::class, 'completeMarketPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market-complete");
            Route::get("/{$p}/purchase-lists/{purchaseList}/market-stock-receive", [DepartmentProcurementController::class, 'formMarketStockReceive'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market-stock-receive.form");
            Route::post("/{$p}/purchase-lists/{purchaseList}/market-stock-receive", [DepartmentProcurementController::class, 'postMarketStockReceive'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market-stock-receive");
            Route::get("/{$p}/purchase-lists/{purchaseList}/edit", [DepartmentProcurementController::class, 'editReturnedPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.edit");
            Route::post("/{$p}/purchase-lists/{purchaseList}/resubmit", [DepartmentProcurementController::class, 'resubmitReturnedPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.resubmit");
            Route::get("/{$p}/purchase-lists/{purchaseList}", [DepartmentProcurementController::class, 'showPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.show");
        }
    });

    // Accounting & expenses
    Route::middleware('plan.feature:accounting_expenses_system')->group(function () {
        Route::middleware('hotel.permission:expenses.view|expenses.manage')->group(function () {
            Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
            Route::get('/stay-view/cash-book', [ExpenseController::class, 'cashBook'])->name('stay-view.cash-book');
            Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
            Route::post('/expenses/deposit', [ExpenseController::class, 'storeDeposit'])->name('expenses.deposit');
            Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
        });

        Route::middleware('hotel.permission:accounts.view|accounts.manage')->group(function () {
            Route::get('/accounts', [AccountsController::class, 'index'])->name('accounts.index');
            Route::post('/accounts/companies', [AccountsController::class, 'storeCompany'])->name('accounts.companies.store');
            Route::post('/accounts/vendors', [AccountsController::class, 'storeVendor'])->name('accounts.vendors.store');
            Route::get('/accounts/purchase-orders/create', [AccountsController::class, 'createPurchaseOrder'])->name('accounts.purchase-orders.create');
            Route::post('/accounts/purchase-orders', [AccountsController::class, 'storePurchaseOrder'])->name('accounts.purchase-orders.store');
            Route::post('/accounts/purchase-orders/{order}/pay', [AccountsController::class, 'payPurchaseOrder'])->name('accounts.purchase-orders.pay');
            Route::post('/accounts/bar-purchase-lists/{purchaseList}/approve', [AccountsController::class, 'approveBarPurchaseList'])->name('accounts.bar-purchase-lists.approve');
            Route::post('/accounts/bar-purchase-lists/{purchaseList}/reject', [AccountsController::class, 'rejectBarPurchaseList'])->name('accounts.bar-purchase-lists.reject');
            Route::post('/accounts/store-purchase-orders/{order}/approve', [AccountsController::class, 'approveStoreDeskPurchaseOrder'])->name('accounts.store-purchase-orders.approve');
            Route::post('/accounts/store-purchase-orders/{order}/reject', [AccountsController::class, 'rejectStoreDeskPurchaseOrder'])->name('accounts.store-purchase-orders.reject');
            Route::get('/accounts/reconciliation/export', [AccountsController::class, 'exportReconciliation'])->name('accounts.reconciliation.export');
        });

        Route::middleware('hotel.permission:reception.view|reception.manage')->group(function () {
            Route::get('/reception', [ReceptionController::class, 'index'])->name('reception.index');
            $wf = 'reception';
            $p = 'reception';
            Route::get("/{$p}/purchase-lists/create", [DepartmentProcurementController::class, 'createPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.create");
            Route::post("/{$p}/purchase-lists", [DepartmentProcurementController::class, 'storePurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.store");
            Route::get("/{$p}/purchase-lists/{purchaseList}/print", [DepartmentProcurementController::class, 'printPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.print");
            Route::get("/{$p}/purchase-lists/{purchaseList}/received", [DepartmentProcurementController::class, 'showReceivedPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.received.show");
            Route::get("/{$p}/purchase-lists/{purchaseList}/respond", [DepartmentProcurementController::class, 'respondPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.respond");
            Route::post("/{$p}/purchase-lists/{purchaseList}/respond", [DepartmentProcurementController::class, 'submitRespondPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.respond.submit");
            Route::get("/{$p}/purchase-lists/{purchaseList}/market", [DepartmentProcurementController::class, 'formMarketPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market.form");
            Route::post("/{$p}/purchase-lists/{purchaseList}/market-draft", [DepartmentProcurementController::class, 'saveMarketPurchaseDraft'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market-draft");
            Route::post("/{$p}/purchase-lists/{purchaseList}/market-complete", [DepartmentProcurementController::class, 'completeMarketPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market-complete");
            Route::get("/{$p}/purchase-lists/{purchaseList}/market-stock-receive", [DepartmentProcurementController::class, 'formMarketStockReceive'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market-stock-receive.form");
            Route::post("/{$p}/purchase-lists/{purchaseList}/market-stock-receive", [DepartmentProcurementController::class, 'postMarketStockReceive'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market-stock-receive");
            Route::get("/{$p}/purchase-lists/{purchaseList}/edit", [DepartmentProcurementController::class, 'editReturnedPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.edit");
            Route::post("/{$p}/purchase-lists/{purchaseList}/resubmit", [DepartmentProcurementController::class, 'resubmitReturnedPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.resubmit");
            Route::get("/{$p}/purchase-lists/{purchaseList}", [DepartmentProcurementController::class, 'showPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.show");
        });
    });

    // Point of sale + bar
    Route::middleware('plan.feature:point_of_sale_system')->group(function () {
        Route::middleware('hotel.permission:bar.view|bar.manage')->group(function () {
            Route::get('/bar', [BarController::class, 'index'])->name('bar.index');
            Route::post('/bar/store-indents/{indent}/receive', [BarController::class, 'receiveStoreIndent'])->name('bar.store-indents.receive');
            Route::post('/bar/sales', [BarController::class, 'storeBarSale'])->name('bar.sales.store');
            $wf = 'bar';
            $p = 'bar';
            Route::get("/{$p}/purchase-lists/create", [DepartmentProcurementController::class, 'createPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.create");
            Route::post("/{$p}/purchase-lists", [DepartmentProcurementController::class, 'storePurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.store");
            Route::get("/{$p}/purchase-lists/{purchaseList}/print", [DepartmentProcurementController::class, 'printPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.print");
            Route::get("/{$p}/purchase-lists/{purchaseList}/received", [DepartmentProcurementController::class, 'showReceivedPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.received.show");
            Route::get("/{$p}/purchase-lists/{purchaseList}/respond", [DepartmentProcurementController::class, 'respondPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.respond");
            Route::post("/{$p}/purchase-lists/{purchaseList}/respond", [DepartmentProcurementController::class, 'submitRespondPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.respond.submit");
            Route::get("/{$p}/purchase-lists/{purchaseList}/market", [DepartmentProcurementController::class, 'formMarketPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market.form");
            Route::post("/{$p}/purchase-lists/{purchaseList}/market-draft", [DepartmentProcurementController::class, 'saveMarketPurchaseDraft'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market-draft");
            Route::post("/{$p}/purchase-lists/{purchaseList}/market-complete", [DepartmentProcurementController::class, 'completeMarketPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market-complete");
            Route::get("/{$p}/purchase-lists/{purchaseList}/market-stock-receive", [DepartmentProcurementController::class, 'formMarketStockReceive'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market-stock-receive.form");
            Route::post("/{$p}/purchase-lists/{purchaseList}/market-stock-receive", [DepartmentProcurementController::class, 'postMarketStockReceive'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.market-stock-receive");
            Route::get("/{$p}/purchase-lists/{purchaseList}/edit", [DepartmentProcurementController::class, 'editReturnedPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.edit");
            Route::post("/{$p}/purchase-lists/{purchaseList}/resubmit", [DepartmentProcurementController::class, 'resubmitReturnedPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.resubmit");
            Route::get("/{$p}/purchase-lists/{purchaseList}", [DepartmentProcurementController::class, 'showPurchaseList'])
                ->defaults('procurement_workflow', $wf)->name("{$p}.purchase-lists.show");
        });

        Route::middleware('hotel.permission:pos.kitchen')->group(function () {
            Route::get('/pos/kitchen', [KitchenDisplayController::class, 'index'])->name('pos.kitchen');
            Route::post('/pos/kitchen/orders/{order}/status', [KitchenDisplayController::class, 'updateStatus'])
                ->name('pos.kitchen.status');
        });

        Route::middleware('hotel.permission:pos.view|pos.manage')->group(function () {
            Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
            Route::get('/pos/report', [PosController::class, 'report'])->name('pos.report');
            Route::post('/pos/orders', [PosController::class, 'store'])->name('pos.orders.store');
            Route::put('/pos/orders/{order}', [PosController::class, 'update'])->name('pos.orders.update');
            Route::get('/pos/orders/{order}', [PosController::class, 'show'])->name('pos.orders.show');
            Route::post('/pos/orders/{order}/bill', [PosController::class, 'bill'])->name('pos.orders.bill');
            Route::post('/pos/orders/{order}/pay', [PosController::class, 'pay'])->name('pos.orders.pay');
            Route::delete('/pos/orders/{order}', [PosController::class, 'destroy'])->name('pos.orders.destroy');
        });

        Route::middleware('hotel.permission:bar.manage')->group(function () {
            Route::get('/bar/items/create', [BarController::class, 'createItem'])->name('bar.items.create');
            Route::post('/bar/items', [BarController::class, 'storeItem'])->name('bar.items.store');
            Route::get('/bar/items/{item}/edit', [BarController::class, 'editItem'])->name('bar.items.edit');
            Route::put('/bar/items/{item}', [BarController::class, 'updateItem'])->name('bar.items.update');
            Route::delete('/bar/items/{item}', [BarController::class, 'destroyItem'])->name('bar.items.destroy');
        });
    });

    // Purchase & inventory
    Route::middleware('plan.feature:purchase_inventory_management')->group(function () {
        Route::middleware('hotel.permission:stores.view|stores.manage')->group(function () {
            Route::get('/stores', [StoresController::class, 'index'])->name('stores.index');
            Route::post('/stores/department-purchase-lists/batch-submit', [StoresController::class, 'batchSubmitDepartmentPurchaseLists'])
                ->name('stores.department-purchase-lists.batch-submit');
            Route::post('/stores/department-purchase-lists/{purchaseList}/return', [StoresController::class, 'returnDepartmentPurchaseList'])
                ->name('stores.department-purchase-lists.return');
            Route::post('/stores/department-purchase-lists/{purchaseList}/submit-to-accounts', [StoresController::class, 'submitDepartmentPurchaseListToAccounts'])
                ->name('stores.department-purchase-lists.submit-to-accounts');
            Route::get('/stores/reports/download', [StoresController::class, 'downloadStoreReport'])->name('stores.reports.download');
            Route::post('/stores/purchase-orders', [StoresController::class, 'storePurchaseOrder'])->name('stores.purchase-orders.store');
            Route::put('/stores/purchase-orders/{order}', [StoresController::class, 'updatePurchaseOrder'])->name('stores.purchase-orders.update');
            Route::post('/stores/purchase-orders/{order}/approve', [StoresController::class, 'approvePurchaseOrder'])->name('stores.purchase-orders.approve');
            Route::post('/stores/purchase-orders/{order}/submit-to-accounts', [StoresController::class, 'submitStorePurchaseOrderToAccounts'])->name('stores.purchase-orders.submit-to-accounts');
            Route::post('/stores/purchase-orders/{order}/invoice', [StoresController::class, 'invoicePurchaseOrder'])->name('stores.purchase-orders.invoice');
            Route::get('/stores/purchase-orders/{order}/print', [StoresController::class, 'printStorePurchaseOrder'])->name('stores.purchase-orders.print');
            Route::get('/stores/purchase-orders/{order}/invoice-print', [StoresController::class, 'printStorePurchaseOrderInvoice'])->name('stores.purchase-orders.invoice-print');
            Route::post('/stores/purchase-orders/{order}/invoice-email', [StoresController::class, 'emailStorePurchaseOrderInvoice'])->name('stores.purchase-orders.invoice-email');
            Route::get('/stores/purchase-orders/{order}/receive', [StoresController::class, 'showPurchaseOrderGoodsReceive'])->name('stores.purchase-orders.receive');
            Route::post('/stores/purchase-orders/{order}/receive-draft', [StoresController::class, 'savePurchaseOrderReceiveDraft'])->name('stores.purchase-orders.receive-draft');
            Route::post('/stores/invoices/{order}/goods-receive', [StoresController::class, 'storeGoodsReceive'])->name('stores.invoices.goods-receive');
            Route::get('/stores/consumptions/{consumption}', [StoresController::class, 'showConsumption'])->name('stores.consumptions.show');
            Route::get('/stores/indents/{indent}', [StoresController::class, 'showIndent'])->name('stores.indents.show');
            Route::post('/stores/consumptions', [StoresController::class, 'storeConsumption'])->name('stores.consumptions.store');
            Route::post('/stores/indents', [StoresController::class, 'storeIndent'])->name('stores.indents.store');
            Route::put('/stores/indents/{indent}', [StoresController::class, 'updateIndent'])->name('stores.indents.update');
            Route::post('/stores/indents/{indent}/approve', [StoresController::class, 'approveIndent'])->name('stores.indents.approve');
            Route::post('/stores/indents/{indent}/receive', [StoresController::class, 'receiveIndent'])->name('stores.indents.receive');
            Route::delete('/stores/indents/{indent}', [StoresController::class, 'destroyIndent'])->name('stores.indents.destroy');
            Route::delete('/stores/purchase-orders/{order}', [StoresController::class, 'destroyPurchaseOrder'])->name('stores.purchase-orders.destroy');
            Route::get('/stores/items/sell-price-recommendations', [StoresController::class, 'itemSellPriceRecommendations'])->name('stores.items.sell-price-recommendations');
            Route::post('/stores/items', [StoresController::class, 'storeItem'])->name('stores.items.store');
            Route::put('/stores/items/{item}', [StoresController::class, 'updateItem'])->name('stores.items.update');
            Route::delete('/stores/items/{item}', [StoresController::class, 'destroyItem'])->name('stores.items.destroy');
            Route::post('/stores/categories', [StoresController::class, 'storeCategory'])->name('stores.categories.store');
            Route::get('/stores/categories/{category}/catalog-options', [StoresController::class, 'categoryCatalogOptions'])->name('stores.categories.catalog-options');
            Route::put('/stores/categories/{category}', [StoresController::class, 'updateCategory'])->name('stores.categories.update');
            Route::delete('/stores/categories/{category}', [StoresController::class, 'destroyCategory'])->name('stores.categories.destroy');
            Route::post('/stores/tax-groups', [StoresController::class, 'storeTaxGroup'])->name('stores.tax-groups.store');
            Route::put('/stores/tax-groups/{taxGroup}', [StoresController::class, 'updateTaxGroup'])->name('stores.tax-groups.update');
            Route::delete('/stores/tax-groups/{taxGroup}', [StoresController::class, 'destroyTaxGroup'])->name('stores.tax-groups.destroy');
            Route::post('/stores/packages', [StoresController::class, 'storePackage'])->name('stores.packages.store');
            Route::put('/stores/packages/{package}', [StoresController::class, 'updatePackage'])->name('stores.packages.update');
            Route::delete('/stores/packages/{package}', [StoresController::class, 'destroyPackage'])->name('stores.packages.destroy');
            Route::post('/stores/vendors', [StoresController::class, 'storeVendor'])->name('stores.vendors.store');
            Route::put('/stores/vendors/{vendor}', [StoresController::class, 'updateVendor'])->name('stores.vendors.update');
            Route::delete('/stores/vendors/{vendor}', [StoresController::class, 'destroyVendor'])->name('stores.vendors.destroy');
            Route::post('/stores/departments', [StoresController::class, 'storeDepartment'])->name('stores.departments.store');
            Route::put('/stores/departments/{department}', [StoresController::class, 'updateDepartment'])->name('stores.departments.update');
            Route::delete('/stores/departments/{department}', [StoresController::class, 'destroyDepartment'])->name('stores.departments.destroy');
        });

        Route::middleware('hotel.permission:dept_stores.dept_stock.view|dept_stores.store_request.create|dept_stores.consumption.view')->group(function () {
            Route::get('/department-stores', [DepartmentStoresController::class, 'index'])->name('department-stores.index');
            Route::post('/department-stores/store-requests', [DepartmentStoresController::class, 'storeStoreRequest'])->name('department-stores.store-requests.store');
            Route::put('/department-stores/store-requests/{indent}', [DepartmentStoresController::class, 'updateStoreRequest'])->name('department-stores.store-requests.update');
            Route::delete('/department-stores/store-requests/{indent}', [DepartmentStoresController::class, 'destroyStoreRequest'])->name('department-stores.store-requests.destroy');
            Route::post('/department-stores/store-requests/{indent}/receive', [DepartmentStoresController::class, 'receiveStoreRequest'])->name('department-stores.store-requests.receive');
            Route::get('/department-stores/store-requests/{indent}', [DepartmentStoresController::class, 'showStoreRequest'])->name('department-stores.store-requests.show');
            Route::post('/department-stores/consumptions', [DepartmentStoresController::class, 'storeConsumption'])->name('department-stores.consumptions.store');
            Route::get('/department-stores/consumptions/{consumption}', [DepartmentStoresController::class, 'showConsumption'])->name('department-stores.consumptions.show');
        });
    });

    Route::middleware(['plan.feature:revenue_management_software', 'hotel.permission:analytics.view'])->prefix('analytics')->name('analytics.')->group(function () {
        Route::get('/hotel-performance', [AnalyticsController::class, 'hotelPerformance'])
            ->middleware('plan.capability:analytics.performance')
            ->name('hotel-performance');
        Route::get('/daily-report', [AnalyticsController::class, 'dailyReport'])
            ->middleware('plan.capability:analytics.daily_report')
            ->name('daily-report');
        Route::get('/trend-analysis', [AnalyticsController::class, 'trendAnalysis'])
            ->middleware('plan.capability:analytics.trend')
            ->name('trend-analysis');
        Route::get('/dynamic-pricing', [AnalyticsController::class, 'dynamicPricing'])
            ->middleware('plan.capability:analytics.dynamic_pricing')
            ->name('dynamic-pricing');
        Route::get('/pickup-report', [AnalyticsController::class, 'pickupReport'])
            ->middleware('plan.capability:analytics.pickup')
            ->name('pickup-report');
    });

    Route::middleware(['plan.feature:channel_manager', 'hotel.permission:channel_manager.view|channel_manager.manage'])->prefix('channel-manager')->name('channel-manager.')->group(function () {
        Route::get('/update-rates', [UpdateRatesController::class, 'index'])->name('update-rates');
        Route::post('/update-rates', [UpdateRatesController::class, 'store'])->name('update-rates.store');
        Route::post('/update-rates/availability', [UpdateRatesController::class, 'updateAvailability'])->name('update-rates.availability');
        Route::post('/update-rates/events', [UpdateRatesController::class, 'storeEvent'])->name('update-rates.events');
        Route::get('/update-rooms', [UpdateRoomsController::class, 'index'])->name('update-rooms');
        Route::post('/update-rooms', [UpdateRoomsController::class, 'store'])->name('update-rooms.store');
        Route::get('/bulk-update', [BulkUpdateController::class, 'index'])
            ->middleware('plan.capability:cm.bulk_update')
            ->name('bulk-update');
        Route::post('/bulk-update', [BulkUpdateController::class, 'store'])
            ->middleware('plan.capability:cm.bulk_update')
            ->name('bulk-update.store');
        Route::get('/live-bookings', [LiveBookingsController::class, 'index'])->name('live-bookings');
        Route::get('/live-bookings/poll', [LiveBookingsController::class, 'poll'])->name('live-bookings.poll');
        Route::get('/live-bookings/export', [LiveBookingsController::class, 'export'])->name('live-bookings.export');
        Route::post('/live-bookings/sync', [LiveBookingsController::class, 'sync'])->name('live-bookings.sync');
        Route::middleware('plan.capability:cm.ota_content')->group(function () {
            Route::get('/ota-mapping', [OtaMappingController::class, 'index'])->name('ota-mapping');
            Route::post('/ota-mapping/fetch-property', [OtaMappingController::class, 'fetchProperty'])->name('ota-mapping.fetch-property');
            Route::post('/ota-mapping/sync-multipliers', [OtaMappingController::class, 'syncMultipliers'])->name('ota-mapping.sync-multipliers');
            Route::post('/ota-mapping/{slug}', [OtaMappingController::class, 'store'])->name('ota-mapping.store');
            Route::get('/ota-content', [OtaContentController::class, 'index'])->name('ota-content.index');
            Route::post('/ota-content/refresh', [OtaContentController::class, 'refresh'])->name('ota-content.refresh');
        });
        Route::get('/ota-commission', [OtaCommissionController::class, 'index'])->name('ota-commission');
        Route::get('/messages', [MessagesController::class, 'index'])->name('messages.index');
        Route::post('/messages/sync', [MessagesController::class, 'sync'])->name('messages.sync');

        Route::middleware('plan.feature:reviews_reputation_management')->group(function () {
            Route::get('/reviews', [ReviewsController::class, 'index'])->name('reviews.index');
            Route::post('/reviews/sync', [ReviewsController::class, 'sync'])->name('reviews.sync');
        });
    });

    Route::middleware(['plan.feature:groups_chain_hotels_system', 'hotel.permission:branches.view|branches.manage'])->group(function () {
        Route::post('/branches/switch', [BranchController::class, 'switch'])->name('branches.switch');
        Route::resource('branches', BranchController::class)->except(['show']);
    });

    Route::middleware(['plan.feature:hr_employee_management_system'])->group(function () {
        Route::middleware('hotel.permission:hr.view|hr.manage|staff.view')->group(function () {
            Route::get('/hr', [HrController::class, 'index'])->name('hr.index');
            Route::post('/hr/departments', [HrController::class, 'storeDepartment'])
                ->middleware('hotel.permission:hr.manage|staff.manage')
                ->name('hr.departments.store');
            Route::put('/hr/departments/{department}', [HrController::class, 'updateDepartment'])
                ->middleware('hotel.permission:hr.manage|staff.manage')
                ->name('hr.departments.update');
            Route::delete('/hr/departments/{department}', [HrController::class, 'destroyDepartment'])
                ->middleware('hotel.permission:hr.manage|staff.manage')
                ->name('hr.departments.destroy');
            Route::post('/hr/attendance', [HrController::class, 'storeAttendance'])->middleware('hotel.permission:hr.manage')->name('hr.attendance.store');
            Route::post('/hr/leave', [HrController::class, 'storeLeave'])
                ->middleware('hotel.permission:hr.leave.apply|hr.manage')
                ->name('hr.leave.store');
            Route::post('/hr/leave/{leaveRequest}/approve', [HrController::class, 'approveLeave'])
                ->middleware('hotel.permission:hr.leave.approve|hr.manage')
                ->name('hr.leave.approve');
            Route::post('/hr/leave/{leaveRequest}/reject', [HrController::class, 'rejectLeave'])
                ->middleware('hotel.permission:hr.leave.approve|hr.manage')
                ->name('hr.leave.reject');
        });

        Route::middleware('hotel.permission:roles.manage')->group(function () {
            Route::get('/roles/matrix', [RoleMatrixController::class, 'index'])->name('roles.matrix');
            Route::post('/roles/matrix', [RoleMatrixController::class, 'update'])->name('roles.matrix.update');
            Route::get('/roles/assignments', [RoleAssignmentController::class, 'index'])->name('roles.assignments');
            Route::post('/roles/assignments', [RoleAssignmentController::class, 'store'])->name('roles.assignments.store');
            Route::post('/roles/{role}/reset', [RoleController::class, 'reset'])->name('roles.reset');
            Route::resource('roles', RoleController::class)->except(['show']);
        });

        Route::middleware('hotel.permission:staff.manage')->prefix('invitations')->name('invitations.')->group(function () {
            Route::get('/', [StaffInvitationController::class, 'index'])->name('index');
            Route::get('/settings', [StaffInvitationController::class, 'settings'])->name('settings');
            Route::post('/settings', [StaffInvitationController::class, 'updateSettings'])->name('settings.update');
            Route::post('/{staff}/resend', [StaffInvitationController::class, 'resend'])->name('resend');
            Route::post('/{staff}/revoke', [StaffInvitationController::class, 'revoke'])->name('revoke');
        });

        Route::middleware('hotel.permission:staff.manage|roles.manage|audit.view|access.security.manage')->prefix('access-security')->name('access-security.')->group(function () {
            Route::get('/', [AccessSecurityController::class, 'index'])->name('index');
            Route::post('/settings', [AccessSecurityController::class, 'updateSettings'])
                ->middleware('hotel.permission:access.security.manage|staff.manage')
                ->name('settings.update');
            Route::post('/staff/{staff}/unlock', [AccessSecurityController::class, 'unlock'])
                ->middleware('hotel.permission:access.security.manage|staff.manage')
                ->name('unlock');
            Route::delete('/sessions/{sessionId}', [AccessSecurityController::class, 'revokeSession'])
                ->middleware('hotel.permission:access.security.manage|staff.manage')
                ->name('sessions.revoke');
            Route::post('/staff/{staff}/sessions/revoke-all', [AccessSecurityController::class, 'revokeAllSessions'])
                ->middleware('hotel.permission:access.security.manage|staff.manage')
                ->name('sessions.revoke-all');
        });

        Route::middleware('hotel.permission:staff.view|staff.manage')->group(function () {
            Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
            Route::get('/staff/export/{format}', [StaffController::class, 'export'])->whereIn('format', ['csv', 'xlsx'])->name('staff.export');
        });

        Route::middleware('hotel.permission:staff.manage')->group(function () {
            Route::resource('staff', StaffController::class)->except(['index', 'show']);
            Route::post('/staff/{staff}/invitation', [StaffController::class, 'resendInvitation'])
                ->name('staff.invitation');
            Route::post('/staff/{staff}/archive', [StaffController::class, 'archive'])->name('staff.archive');
            Route::post('/staff/{staff}/restore', [StaffController::class, 'restore'])->name('staff.restore');
            Route::post('/staff/{staff}/unlock', [StaffController::class, 'unlock'])->name('staff.unlock');
        });

        Route::middleware('hotel.permission:staff.gdpr|staff.manage')->group(function () {
            Route::get('/staff/{staff}/gdpr-export', [StaffController::class, 'gdprExport'])->name('staff.gdpr-export');
            Route::post('/staff/{staff}/gdpr-erase', [StaffController::class, 'gdprErase'])->name('staff.gdpr-erase');
        });

        Route::get('/staff/{staff}', [StaffController::class, 'show'])
            ->whereNumber('staff')
            ->middleware('hotel.permission:staff.view|staff.manage')
            ->name('staff.show');
    });

    Route::middleware(['plan.feature:crm_leads_management_system', 'hotel.permission:crm.view|crm.manage'])->prefix('crm')->name('crm.')->group(function () {
        Route::get('/', [CrmLeadController::class, 'index'])->name('index');
        Route::post('/leads', [CrmLeadController::class, 'store'])
            ->middleware('hotel.permission:crm.manage')
            ->name('leads.store');
        Route::put('/leads/{lead}', [CrmLeadController::class, 'update'])
            ->middleware('hotel.permission:crm.manage')
            ->name('leads.update');
    });

    Route::middleware(['plan.feature:housekeeping_maintenance_system', 'hotel.permission:linen.manage|hk.manage'])->prefix('linen')->name('linen.')->group(function () {
        Route::get('/', [LinenBatchController::class, 'index'])->name('index');
        Route::post('/batches', [LinenBatchController::class, 'store'])->name('batches.store');
        Route::post('/batches/{batch}/advance', [LinenBatchController::class, 'advance'])->name('batches.advance');
    });

    Route::middleware('hotel.permission:it.tickets.view|it.tickets.manage')->prefix('it/tickets')->name('it.tickets.')->group(function () {
        Route::get('/', [ItTicketController::class, 'index'])->name('index');
        Route::post('/', [ItTicketController::class, 'store'])->name('store');
        Route::post('/{ticket}/resolve', [ItTicketController::class, 'resolve'])
            ->middleware('hotel.permission:it.tickets.manage')
            ->name('resolve');
    });

    // Shared Lost & Found register (PMS + Housekeeping + Physical Security).
    Route::middleware([
        'plan.feature:property_management_system|physical_security_management',
        'hotel.permission:pms.view|pms.manage|hk.view|hk.manage|security.view|security.lost_found.manage',
    ])->group(function () {
        Route::get('/lost-found', [LostFoundController::class, 'index'])->name('lost-found.index');
        Route::post('/lost-found', [LostFoundController::class, 'store'])
            ->middleware('hotel.permission:pms.manage|hk.manage|hk.view|security.lost_found.manage|pms.view')
            ->name('lost-found.store');
        Route::post('/lost-found/{item}', [LostFoundController::class, 'update'])
            ->middleware('hotel.permission:pms.manage|hk.manage|security.lost_found.manage|pms.view')
            ->name('lost-found.update');
        Route::post('/lost-found/{item}/notify-guest', [LostFoundController::class, 'notifyGuest'])
            ->middleware('hotel.permission:pms.manage|pms.view|security.lost_found.manage')
            ->name('lost-found.notify-guest');
    });

    Route::middleware('plan.feature:physical_security_management')->prefix('security')->name('security.')->group(function () {
        Route::get('/dashboard', [SecurityDashboardController::class, 'index'])
            ->middleware('hotel.permission:security.view')
            ->name('dashboard');
        Route::get('/dashboard/alerts', [SecurityDashboardController::class, 'alertsPoll'])
            ->middleware('hotel.permission:security.view')
            ->name('dashboard.alerts');

        Route::middleware('hotel.permission:security.personnel.manage')->group(function () {
            Route::get('/personnel', [SecurityPersonnelController::class, 'index'])->name('personnel.index');
            Route::post('/personnel', [SecurityPersonnelController::class, 'store'])->name('personnel.store');
            Route::put('/personnel/{securityPersonnel}', [SecurityPersonnelController::class, 'update'])->name('personnel.update');
        });

        Route::middleware('hotel.permission:security.devices.view|security.devices.manage')->group(function () {
            Route::get('/devices', [SecurityDeviceController::class, 'index'])->name('devices.index');
            Route::get('/devices/{securityDevice}', [SecurityDeviceController::class, 'show'])->name('devices.show');
        });
        Route::middleware('hotel.permission:security.devices.manage')->group(function () {
            Route::post('/devices', [SecurityDeviceController::class, 'store'])->name('devices.store');
            Route::post('/devices/{securityDevice}/simulate', [SecurityDeviceController::class, 'simulate'])->name('devices.simulate');
            Route::post('/devices/{securityDevice}/webhook-token', [SecurityDeviceController::class, 'rotateWebhookToken'])->name('devices.webhook-token');
        });

        Route::middleware('hotel.permission:security.access.view|security.access.manage')->group(function () {
            Route::get('/access', [SecurityAccessController::class, 'index'])->name('access.index');
        });
        Route::middleware('hotel.permission:security.access.manage')->group(function () {
            Route::post('/access/credentials', [SecurityAccessController::class, 'storeCredential'])->name('access.credentials.store');
            Route::delete('/access/credentials/{securityCredential}', [SecurityAccessController::class, 'revokeCredential'])->name('access.credentials.revoke');
            Route::post('/access/manual', [SecurityAccessController::class, 'logManual'])->name('access.manual');
        });

        Route::middleware('hotel.permission:security.shifts.view|security.shifts.manage')->group(function () {
            Route::get('/shifts', [SecurityShiftController::class, 'index'])->name('shifts.index');
            Route::post('/shifts/{securityShift}/check-in', [SecurityShiftController::class, 'checkIn'])->name('shifts.check-in');
            Route::post('/shifts/{securityShift}/check-out', [SecurityShiftController::class, 'checkOut'])->name('shifts.check-out');
        });
        Route::post('/shifts', [SecurityShiftController::class, 'store'])
            ->middleware('hotel.permission:security.shifts.manage')
            ->name('shifts.store');

        Route::middleware('hotel.permission:security.patrol|security.patrols.manage')->group(function () {
            Route::get('/patrols', [SecurityPatrolController::class, 'index'])->name('patrols.index');
            Route::get('/patrols/scan/{token}', [SecurityPatrolController::class, 'scanPage'])->name('patrols.scan-page');
            Route::post('/patrols/scan', [SecurityPatrolController::class, 'scan'])->name('patrols.scan');
        });
        Route::middleware('hotel.permission:security.patrols.manage')->group(function () {
            Route::post('/checkpoints', [SecurityPatrolController::class, 'storeCheckpoint'])->name('checkpoints.store');
            Route::get('/checkpoints/{securityCheckpoint}/qr', [SecurityPatrolController::class, 'checkpointQr'])->name('checkpoints.qr');
            Route::post('/patrols', [SecurityPatrolController::class, 'storePatrol'])->name('patrols.store');
        });

        Route::middleware('hotel.permission:security.incidents.view|security.incidents.report|security.incidents.manage')->group(function () {
            Route::get('/incidents', [SecurityIncidentController::class, 'index'])->name('incidents.index');
            Route::get('/incidents/evidence/{securityEvidence}/download', [SecurityIncidentController::class, 'downloadEvidence'])->name('incidents.evidence.download');
            Route::get('/incidents/{securityIncident}', [SecurityIncidentController::class, 'show'])->name('incidents.show');
        });
        Route::post('/incidents', [SecurityIncidentController::class, 'store'])
            ->middleware('hotel.permission:security.incidents.report|security.incidents.manage')
            ->name('incidents.store');
        Route::middleware('hotel.permission:security.incidents.manage')->group(function () {
            Route::put('/incidents/{securityIncident}', [SecurityIncidentController::class, 'update'])->name('incidents.update');
            Route::post('/incidents/{securityIncident}/evidence', [SecurityIncidentController::class, 'attachEvidence'])->name('incidents.evidence');
        });

        Route::middleware('hotel.permission:security.visitors.view|security.visitors.manage')->group(function () {
            Route::get('/visitors', [SecurityVisitorController::class, 'index'])->name('visitors.index');
        });
        Route::middleware('hotel.permission:security.visitors.manage')->group(function () {
            Route::post('/visitors/check-in', [SecurityVisitorController::class, 'checkIn'])->name('visitors.check-in');
            Route::post('/visitors/{securityVisitor}/check-out', [SecurityVisitorController::class, 'checkOut'])->name('visitors.check-out');
        });

        Route::middleware('hotel.permission:security.alerts.view|security.alerts.manage')->group(function () {
            Route::get('/alerts', [SecurityAlertController::class, 'index'])->name('alerts.index');
        });
        Route::middleware('hotel.permission:security.alerts.manage')->group(function () {
            Route::post('/alerts/{securityAlert}/acknowledge', [SecurityAlertController::class, 'acknowledge'])->name('alerts.acknowledge');
            Route::post('/alerts/{securityAlert}/resolve', [SecurityAlertController::class, 'resolve'])->name('alerts.resolve');
        });

        // Legacy security URLs → shared register (PMS / HK / Security one list).
        Route::get('/lost-found', [SecurityLostFoundController::class, 'index'])
            ->middleware('hotel.permission:security.view|security.lost_found.manage')
            ->name('lost-found.index');
        Route::post('/lost-found', [SecurityLostFoundController::class, 'store'])
            ->middleware('hotel.permission:security.lost_found.manage')
            ->name('lost-found.store');
        Route::put('/lost-found/{item}', [SecurityLostFoundController::class, 'update'])
            ->middleware('hotel.permission:security.lost_found.manage')
            ->name('lost-found.update');
        Route::post('/personnel/enroll-staff/{staff}', [SecurityPersonnelController::class, 'enrollStaff'])
            ->middleware('hotel.permission:security.personnel.manage')
            ->whereNumber('staff')
            ->name('personnel.enroll-staff');

        Route::get('/reports', [SecurityReportController::class, 'index'])
            ->middleware('hotel.permission:security.reports.view')
            ->name('reports.index');
    });
});

Route::middleware(['auth', 'account.active', 'platform.owner'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/admin/settings', [\App\Http\Controllers\Admin\SettingsController::class, 'index'])->name('admin.settings.index');
    Route::put('/admin/settings', [\App\Http\Controllers\Admin\SettingsController::class, 'update'])->name('admin.settings.update');
    Route::post('/admin/settings/backup/run', [\App\Http\Controllers\Admin\SettingsController::class, 'runBackup'])->name('admin.settings.backup.run');
    Route::get('/admin/settings/backup/download/{file}', [\App\Http\Controllers\Admin\SettingsController::class, 'downloadBackup'])->name('admin.settings.backup.download');

    Route::prefix('admin/integrations')->name('admin.integrations.')->group(function () {
        Route::get('/', [AdminIntegrationController::class, 'index'])->name('index');
        Route::put('/channel-manager', [AdminIntegrationController::class, 'updateChannelManager'])->name('channel-manager');
        Route::post('/test-apis', [AdminIntegrationController::class, 'testApis'])->name('test-apis');
    });

    Route::prefix('admin/hotels')->name('admin.hotels.')->group(function () {
        Route::get('/', [HotelController::class, 'index'])->name('index');
        Route::get('/create', [HotelController::class, 'create'])->name('create');
        Route::post('/', [HotelController::class, 'store'])->name('store');
        Route::post('/{hotel}/impersonate', [ImpersonationController::class, 'impersonate'])->name('impersonate');
    });

    Route::prefix('admin/plans')->name('admin.plans.')->group(function () {
        Route::get('/', [PlanController::class, 'index'])->name('index');
        Route::get('/create', [PlanController::class, 'create'])->name('create');
        Route::post('/', [PlanController::class, 'store'])->name('store');
        Route::get('/{plan}/edit', [PlanController::class, 'edit'])->name('edit');
        Route::put('/{plan}', [PlanController::class, 'update'])->name('update');
    });

    Route::get('/admin/support-tickets', [\App\Http\Controllers\Admin\SupportTicketController::class, 'index'])->name('admin.support-tickets.index');
    Route::get('/admin/support-tickets/create', [\App\Http\Controllers\Admin\SupportTicketController::class, 'create'])->name('admin.support-tickets.create');
    Route::post('/admin/support-tickets', [\App\Http\Controllers\Admin\SupportTicketController::class, 'store'])->name('admin.support-tickets.store');
    Route::get('/admin/support-tickets/{support_ticket}', [\App\Http\Controllers\Admin\SupportTicketController::class, 'show'])->name('admin.support-tickets.show');
    Route::put('/admin/support-tickets/{support_ticket}', [\App\Http\Controllers\Admin\SupportTicketController::class, 'update'])->name('admin.support-tickets.update');
    Route::post('/admin/support-tickets/{support_ticket}/reply', [\App\Http\Controllers\Admin\SupportTicketController::class, 'reply'])->name('admin.support-tickets.reply');

    Route::get('/admin/payments', [\App\Http\Controllers\Admin\PaymentController::class, 'index'])->name('admin.payments.index');
    Route::get('/admin/payments/export', [\App\Http\Controllers\Admin\PaymentController::class, 'export'])->name('admin.payments.export');
    Route::put('/admin/payments/{invoice}', [\App\Http\Controllers\Admin\PaymentController::class, 'update'])->name('admin.payments.update');

    Route::get('/admin/usage', [\App\Http\Controllers\Admin\UsageMonitorController::class, 'index'])->name('admin.usage.index');
    Route::get('/admin/reports', [\App\Http\Controllers\Admin\ReportController::class, 'index'])->name('admin.reports.index');
    Route::get('/admin/reports/export', [\App\Http\Controllers\Admin\ReportController::class, 'exportSummary'])->name('admin.reports.export');
    Route::get('/admin/reports/regional', [\App\Http\Controllers\Admin\ReportController::class, 'regional'])->name('admin.reports.regional');
    Route::get('/admin/reports/regional/export', [\App\Http\Controllers\Admin\ReportController::class, 'exportRegional'])->name('admin.reports.regional.export');
    Route::get('/admin/reports/funnel', [\App\Http\Controllers\Admin\ReportController::class, 'funnel'])->name('admin.reports.funnel');
    Route::get('/admin/reports/funnel/export', [\App\Http\Controllers\Admin\ReportController::class, 'exportFunnel'])->name('admin.reports.funnel.export');

    Route::get('/admin/demo-leads', [\App\Http\Controllers\Admin\DemoLeadController::class, 'index'])->name('admin.demo-leads.index');
    Route::get('/admin/demo-leads/create', [\App\Http\Controllers\Admin\DemoLeadController::class, 'create'])->name('admin.demo-leads.create');
    Route::post('/admin/demo-leads', [\App\Http\Controllers\Admin\DemoLeadController::class, 'store'])->name('admin.demo-leads.store');
    Route::get('/admin/demo-leads/{demo_lead}/edit', [\App\Http\Controllers\Admin\DemoLeadController::class, 'edit'])->name('admin.demo-leads.edit');
    Route::put('/admin/demo-leads/{demo_lead}', [\App\Http\Controllers\Admin\DemoLeadController::class, 'update'])->name('admin.demo-leads.update');
    Route::delete('/admin/demo-leads/{demo_lead}', [\App\Http\Controllers\Admin\DemoLeadController::class, 'destroy'])->name('admin.demo-leads.destroy');

    Route::get('/admin/activity-logs', [\App\Http\Controllers\Admin\ActivityLogController::class, 'index'])->name('admin.activity-logs.index');
    Route::get('/admin/activity-logs/export', [\App\Http\Controllers\Admin\ActivityLogController::class, 'export'])->name('admin.activity-logs.export');

    // Vali demo UI routes removed from production platform console.
});
