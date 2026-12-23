<?php

use App\Livewire\NotificationLogs\Index;
use App\Livewire\NotificationLogs\Show;
use App\Models\NotificationLog;
use Livewire\Livewire;

beforeEach(fn () => $this->actingAs(uiUser('Admin')));

function logged(string $email, array $attributes = []): NotificationLog
{
    return NotificationLog::create([
        'notification_type' => 'temperature_deviation', 'mailable_class' => 'DeviationMail',
        'notifiable_type' => 'user', 'notifiable_id' => 1, 'recipient_email' => $email, 'status' => 'sent', ...$attributes,
    ]);
}

it('is closed to other roles', function (string $component) {
    $this->actingAs(uiUser('QA Staff'));

    Livewire::test($component, ['record' => (string) logged('a@x.test')->id])->assertForbidden();
})->with(['list' => Index::class, 'view' => Show::class]);

it('lists newest first and filters by type, status and success', function () {
    logged('old@x.test', ['created_at' => now()->subDay()]);
    logged('new@x.test', ['notification_type' => 'inventory_alert', 'status' => 'failed']);

    Livewire::test(Index::class)->assertSeeInOrder(['new@x.test', 'old@x.test'])->assertSee('Inventory Alert')
        ->set('pendingType', 'inventory_alert')->call('applyFilters')->assertSee('new@x.test')->assertDontSee('old@x.test')
        ->call('resetFilters')->set('pendingStatus', 'sent')->call('applyFilters')->assertSee('old@x.test')->assertDontSee('new@x.test')
        ->call('resetFilters')->set('pendingSuccess', '0')->call('applyFilters')->assertSee('new@x.test')->assertDontSee('old@x.test');
});

it('cannot delete', function () {
    $log = logged('a@x.test');

    Livewire::test(Index::class)->call('delete', $log->id)->assertNotFound();
    Livewire::test(Index::class)->set('selected', [(string) $log->id])->call('deleteSelected')->assertNotFound();
    expect($log->fresh())->not->toBeNull();
});

it('shows the error and payload of one log', function () {
    $log = logged('a@x.test', ['status' => 'failed', 'error_message' => 'SMTP refused', 'data' => ['room' => 'Cold One']]);

    $this->withoutVite()->get(route('app.notification-logs.index'))->assertOk()
        ->assertSee('href="'.route('app.notification-logs.index').'"', false)->assertDontSee('New notification log');
    $this->get(route('app.notification-logs.show', $log))->assertOk()->assertSee('SMTP refused')
        ->assertSee('Cold One')->assertSee('Failed')->assertSee('Back to Logs')->assertDontSee('>Edit<', false);
});
