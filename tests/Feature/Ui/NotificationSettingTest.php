<?php

use App\Livewire\NotificationSettings\Form;
use App\Livewire\NotificationSettings\Index;
use App\Models\NotificationSetting;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    NotificationSetting::query()->delete();
    $this->actingAs(uiUser('Super Admin'));
});

function setting(array $attributes = []): NotificationSetting
{
    return NotificationSetting::create(['event_key' => 'ev_one', 'event_name' => 'Event One', ...$attributes]);
}

it('is for Super Admin only', function (string $component) {
    $this->actingAs(uiUser('Admin'));

    Livewire::test($component)->assertForbidden();
})->with(['list' => Index::class, 'form' => Form::class]);

it('creates a setting with its recipients and resyncs them on edit, keeping the key', function () {
    $role = Role::findOrCreate('QA Manager');
    $user = uiUser('QA Staff', ['name' => 'Recipient Rina']);

    Livewire::test(Form::class)->call('save')->assertHasErrors(['data.event_key' => 'required', 'data.event_name' => 'required'])
        ->set('data.event_key', 'ev_one')->set('data.event_name', 'Event One')
        ->set('data.roles', [(string) $role->id])->set('data.users', [(string) $user->id])
        ->call('save')->assertRedirect(route('app.notification-settings.index'));
    $setting = NotificationSetting::sole();
    expect($setting->roles->pluck('id')->all())->toBe([$role->id])->and($setting->users->pluck('id')->all())->toBe([$user->id]);

    Livewire::test(Form::class)->set('data.event_key', 'ev_one')->set('data.event_name', 'x')->call('save')
        ->assertHasErrors(['data.event_key' => 'unique']);

    Livewire::test(Form::class, ['record' => (string) $setting->id])->assertSet('data.roles', [(string) $role->id])
        ->set('data.event_key', 'changed')->set('data.event_name', 'Renamed')->set('data.roles', [])->call('save')->assertHasNoErrors();

    expect($setting->fresh())->event_key->toBe('ev_one')->event_name->toBe('Renamed')
        ->and($setting->roles()->count())->toBe(0)->and($setting->users()->count())->toBe(1);

    Livewire::test(Index::class)->set('search', 'rina')->assertSee('Renamed');
});

it('deletes in bulk or from the edit page, never from a row', function () {
    $first = setting();
    $second = setting(['event_key' => 'ev_two']);

    Livewire::test(Index::class)->call('delete', $first->id)->assertNotFound();
    Livewire::test(Index::class)->set('selected', [(string) $first->id])->call('deleteSelected');
    Livewire::test(Form::class, ['record' => (string) $second->id])->call('delete')
        ->assertRedirect(route('app.notification-settings.index'));

    expect(NotificationSetting::count())->toBe(0);
});

it('hides Last Updated until it is ticked', function () {
    setting();

    Livewire::test(Index::class)->assertDontSeeHtml('wire:click="sortBy(\'updated_at\')"')
        ->set('visibleColumns', ['updated_at'])->assertSeeHtml('updated_at');
});

it('renders the pages and links them from the sidebar', function () {
    $setting = setting();

    $this->withoutVite()->get(route('app.notification-settings.index'))->assertOk()
        ->assertSee('href="'.route('app.notification-settings.index').'"', false)->assertSee('Column');
    $this->get(route('app.notification-settings.create'))->assertOk()->assertSee('By Roles')->assertSee('By Users');
    $this->get(route('app.notification-settings.edit', $setting))->assertOk()->assertSee('Delete');
});
