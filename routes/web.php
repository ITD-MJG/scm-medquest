<?php

?><?php

use App\Http\Controllers\Auth\AppLogoutController;
use App\Http\Controllers\Auth\FirstTimePasswordChangeController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\ProfileController;
use App\Jobs\ExportTemperaturePdf;
use App\Livewire\ApprovalFlows\Form as ApprovalFlowForm;
use App\Livewire\ApprovalFlows\Index as ApprovalFlowIndex;
use App\Livewire\Auth\Login;
use App\Livewire\Carriers\Form as CarrierForm;
use App\Livewire\Carriers\Index as CarrierIndex;
use App\Livewire\Dashboard;
use App\Livewire\Departments\Form as DepartmentForm;
use App\Livewire\Departments\Index as DepartmentIndex;
use App\Livewire\Locations\Form as LocationForm;
use App\Livewire\Locations\Index as LocationIndex;
use App\Livewire\Locations\Show as LocationShow;
use App\Livewire\NotificationLogs\Index as NotificationLogIndex;
use App\Livewire\NotificationLogs\Show as NotificationLogShow;
use App\Livewire\NotificationSettings\Form as NotificationSettingForm;
use App\Livewire\NotificationSettings\Index as NotificationSettingIndex;
use App\Livewire\Permissions\Form as PermissionForm;
use App\Livewire\Permissions\Index as PermissionIndex;
use App\Livewire\Principals\Form as PrincipalForm;
use App\Livewire\Principals\Index as PrincipalIndex;
use App\Livewire\Products\Form as ProductForm;
use App\Livewire\Products\Index as ProductIndex;
use App\Livewire\Roles\Form as RoleForm;
use App\Livewire\Roles\Index as RoleIndex;
use App\Livewire\Rooms\Form as RoomForm;
use App\Livewire\Rooms\Index as RoomIndex;
use App\Livewire\Rooms\Show as RoomShow;
use App\Livewire\RoomTemperatures\Form as RoomTemperatureForm;
use App\Livewire\RoomTemperatures\Index as RoomTemperatureIndex;
use App\Livewire\SapConnections\Form as SapConnectionForm;
use App\Livewire\SapConnections\Index as SapConnectionIndex;
use App\Livewire\SapConnections\Show as SapConnectionShow;
use App\Livewire\SerialNumbers\Form as SerialNumberForm;
use App\Livewire\SerialNumbers\Index as SerialNumberIndex;
use App\Livewire\TemperatureDeviations\Form as DeviationForm;
use App\Livewire\TemperatureDeviations\Index as DeviationIndex;
use App\Livewire\TemperatureDeviations\Pending as DeviationPending;
use App\Livewire\TemperatureDeviations\Show as DeviationShow;
use App\Livewire\TemperatureHumidities\Form as SheetForm;
use App\Livewire\TemperatureHumidities\Index as SheetIndex;
use App\Livewire\TemperatureHumidities\Pending as SheetPending;
use App\Livewire\TemperatureHumidities\Show as SheetShow;
use App\Livewire\Users\Form as UserForm;
use App\Livewire\Users\Index as UserIndex;
use App\Mail\TemperatureHumidityBulkNotification;
use App\Models\IncomingReceipt;
use App\Support\BrowserPdf;
use App\Traits\HasLocationBasedAccess;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// Redirect root to dashboard
Route::get('/', fn () => redirect(filament()->getHomeUrl()));

// Email preview routes for development
Route::get('/email-preview/review', function () {
    $mailable = new TemperatureHumidityBulkNotification(5, 'review');

    return $mailable;
});

Route::get('/email-preview/acknowledgment', function () {
    $mailable = new TemperatureHumidityBulkNotification(3, 'acknowledgment');

    return $mailable;
});

Route::get('/incoming-receipts/{record}/print', function (IncomingReceipt $record) {
    abort_unless(HasLocationBasedAccess::canAccessLocation((int) $record->location_id), 403);

    $html = view('print.incoming-receipt', [
        'receipt' => $record->load('lines.batch.product', 'signoffs', 'location', 'principal', 'carrier'),
    ]);

    $pdf = BrowserPdf::fromHtml($html)->format('A4')->margins(3, 3, 3, 3)->landscape()->showBackground()->pdf();

    $filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', $record->receipt_no);

    return response($pdf, 200)
        ->header('Content-Type', 'application/pdf')
        ->header('Content-Disposition', 'inline; filename="IncomingReceipt_'.$filename.'.pdf"');
})->name('incoming-receipts.print')->middleware(['auth']);

Route::get('/incoming-receipts-grifols/{record}/print', function (IncomingReceipt $record) {
    abort_unless(HasLocationBasedAccess::canAccessLocation((int) $record->location_id), 403);

    $html = view('print.incoming-grifols', [
        'receipt' => $record->load('lines.batch.product.principal', 'lines.labeledBy', 'lines.room', 'signoffs', 'location', 'principal', 'carrier'),
    ]);

    $pdf = BrowserPdf::fromHtml($html)->format('A4')->margins(3, 3, 3, 3)->landscape()->showBackground()->pdf();

    $filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', $record->receipt_no);

    return response($pdf, 200)
        ->header('Content-Type', 'application/pdf')
        ->header('Content-Disposition', 'inline; filename="IncomingReceiptGrifols_'.$filename.'.pdf"');
})->name('incoming-receipts-grifols.print')->middleware(['auth']);

Route::get('/pdf/exports/{token}', function (string $token) {
    $state = Cache::get(ExportTemperaturePdf::CACHE_PREFIX.$token);

    abort_if(($state['status'] ?? null) !== 'ready' || ($state['user_id'] ?? null) !== auth()->id(), 404);
    abort_unless(Storage::disk(ExportTemperaturePdf::DISK)->exists($state['path']), 404);

    return response(Storage::disk(ExportTemperaturePdf::DISK)->get($state['path']), 200)
        ->header('Content-Type', 'application/pdf')
        ->header('Content-Disposition', 'inline; filename="'.addslashes($state['filename']).'"');
})->name('pdf-exports.preview')->middleware(['auth']);

// Custom logout routes
Route::match(['get', 'post'], '/logout/403', [LogoutController::class, 'logoutFrom403'])->name('logout.403');

Route::get('/pdf/temp-humidity', function () {
    return view('print.header.temperature-humidity');
});
Route::get('/pdf/temp-deviation', function () {
    return view('print.header.temperature-deviation');
});
Route::get('/pdf/temp-humidity-body', function () {
    return view('print.temperature-humidity');
});

// New UI, moved to /dashboard at cutover.
Route::prefix('next')->name('app.')->group(function () {
    Route::get('/login', Login::class)->middleware('guest')->name('login');

    Route::middleware(['auth', 'auth.session', 'account.active'])->group(function () {
        Route::post('/logout', AppLogoutController::class)->name('logout');
        Route::get('/first-time-password-change', [FirstTimePasswordChangeController::class, 'create'])->name('password.first');
        Route::post('/first-time-password-change', [FirstTimePasswordChangeController::class, 'store'])->name('password.first.update');
    });

    Route::middleware(['auth', 'auth.session', 'account.active', 'password.changed'])->group(function () {
        Route::get('/dashboard', Dashboard::class)->name('dashboard');
        Route::get('/temperature-humidities', SheetIndex::class)->name('temperature-humidities.index');
        Route::get('/temperature-humidities/reviewed', SheetPending::class)->name('temperature-humidities.reviewed');
        Route::get('/temperature-humidities/acknowledged', SheetPending::class)->name('temperature-humidities.acknowledged');
        Route::get('/temperature-humidities/create', SheetForm::class)->name('temperature-humidities.create');
        Route::get('/temperature-humidities/{sheet}/edit', SheetForm::class)->whereNumber('sheet')->name('temperature-humidities.edit');
        Route::get('/temperature-humidities/{sheet}', SheetShow::class)->whereNumber('sheet')->name('temperature-humidities.show');
        Route::get('/temperature-deviations', DeviationIndex::class)->name('temperature-deviations.index');
        Route::get('/temperature-deviations/reviewed', DeviationPending::class)->name('temperature-deviations.reviewed');
        Route::get('/temperature-deviations/acknowledged', DeviationPending::class)->name('temperature-deviations.acknowledged');
        Route::get('/temperature-deviations/create', DeviationForm::class)->name('temperature-deviations.create');
        Route::get('/temperature-deviations/{deviation}/edit', DeviationForm::class)->whereNumber('deviation')->name('temperature-deviations.edit');
        Route::get('/temperature-deviations/{deviation}', DeviationShow::class)->whereNumber('deviation')->name('temperature-deviations.show');
        Route::get('/room-temperatures', RoomTemperatureIndex::class)->name('room-temperatures.index');
        Route::get('/room-temperatures/create', RoomTemperatureForm::class)->name('room-temperatures.create');
        Route::get('/room-temperatures/{roomTemperature}/edit', RoomTemperatureForm::class)->name('room-temperatures.edit');
        Route::get('/carriers', CarrierIndex::class)->name('carriers.index');
        Route::get('/carriers/create', CarrierForm::class)->name('carriers.create');
        Route::get('/carriers/{record}/edit', CarrierForm::class)->name('carriers.edit');
        Route::get('/principals', PrincipalIndex::class)->name('principals.index');
        Route::get('/principals/create', PrincipalForm::class)->name('principals.create');
        Route::get('/principals/{record}/edit', PrincipalForm::class)->name('principals.edit');
        Route::get('/products', ProductIndex::class)->name('products.index');
        Route::get('/products/create', ProductForm::class)->name('products.create');
        Route::get('/products/{record}/edit', ProductForm::class)->name('products.edit');
        Route::get('/serial-numbers', SerialNumberIndex::class)->name('serial-numbers.index');
        Route::get('/serial-numbers/create', SerialNumberForm::class)->name('serial-numbers.create');
        Route::get('/serial-numbers/{record}/edit', SerialNumberForm::class)->name('serial-numbers.edit');
        Route::get('/locations', LocationIndex::class)->name('locations.index');
        Route::get('/locations/create', LocationForm::class)->name('locations.create');
        Route::get('/locations/{record}/edit', LocationForm::class)->name('locations.edit');
        Route::get('/locations/{record}', LocationShow::class)->name('locations.show');
        Route::get('/rooms', RoomIndex::class)->name('rooms.index');
        Route::get('/rooms/create', RoomForm::class)->name('rooms.create');
        Route::get('/rooms/{record}/edit', RoomForm::class)->name('rooms.edit');
        Route::get('/rooms/{record}', RoomShow::class)->name('rooms.show');
        Route::get('/departments', DepartmentIndex::class)->name('departments.index');
        Route::get('/departments/create', DepartmentForm::class)->name('departments.create');
        Route::get('/departments/{record}/edit', DepartmentForm::class)->name('departments.edit');
        Route::get('/roles', RoleIndex::class)->name('roles.index');
        Route::get('/roles/create', RoleForm::class)->name('roles.create');
        Route::get('/roles/{record}/edit', RoleForm::class)->name('roles.edit');
        Route::get('/permissions', PermissionIndex::class)->name('permissions.index');
        Route::get('/permissions/create', PermissionForm::class)->name('permissions.create');
        Route::get('/permissions/{record}/edit', PermissionForm::class)->name('permissions.edit');
        Route::get('/users', UserIndex::class)->name('users.index');
        Route::get('/users/create', UserForm::class)->name('users.create');
        Route::get('/users/{record}/edit', UserForm::class)->name('users.edit');
        Route::get('/sap-connections', SapConnectionIndex::class)->name('sap-connections.index');
        Route::get('/sap-connections/create', SapConnectionForm::class)->name('sap-connections.create');
        Route::get('/sap-connections/{record}/edit', SapConnectionForm::class)->name('sap-connections.edit');
        Route::get('/sap-connections/{record}', SapConnectionShow::class)->name('sap-connections.show');
        Route::get('/approval-flows', ApprovalFlowIndex::class)->name('approval-flows.index');
        Route::get('/approval-flows/create', ApprovalFlowForm::class)->name('approval-flows.create');
        Route::get('/approval-flows/{record}/edit', ApprovalFlowForm::class)->name('approval-flows.edit');
        Route::get('/notification-settings', NotificationSettingIndex::class)->name('notification-settings.index');
        Route::get('/notification-settings/create', NotificationSettingForm::class)->name('notification-settings.create');
        Route::get('/notification-settings/{record}/edit', NotificationSettingForm::class)->name('notification-settings.edit');
        Route::get('/notification-logs', NotificationLogIndex::class)->name('notification-logs.index');
        Route::get('/notification-logs/{record}', NotificationLogShow::class)->name('notification-logs.show');
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('/profile/signature', [ProfileController::class, 'signature'])->name('profile.signature');
        Route::delete('/profile/signature', [ProfileController::class, 'destroySignature'])->name('profile.signature.destroy');
        Route::post('/profile/signature-reminder/close', function () {
            session()->put('signature_reminder_closed', true);

            return response()->noContent();
        })->name('profile.signature-reminder.close');
    });
});
