<?php

use App\Support\Navigation;
use Illuminate\Support\Facades\Blade;

function navLabels(string $role): array
{
    return collect(Navigation::for(uiUser($role)))
        ->mapWithKeys(fn (array $group) => [$group['label'] => array_column($group['items'], 'label')])
        ->all();
}

$all = ['All', 'Pending Review', 'Pending Acknowledgement'];
$master = ['Products', 'Principals', 'Carriers', 'Locations', 'Rooms', 'Departments', 'Room Temperatures', 'Serial Numbers'];

it('shows each role the menu it has today', function (string $role, array $expected) {
    expect(navLabels($role))->toBe($expected);
})->with([
    ['Super Admin', [
        'Temperature & Humidity' => $all,
        'Temperature Deviation' => $all,
        'Master Data' => $master,
        'Admin Settings' => ['Users', 'Roles', 'Permissions', 'Approval Flows', 'SAP Connections', 'Notification Settings', 'Notification Logs'],
    ]],
    ['Admin', [
        'Temperature & Humidity' => ['All'],
        'Temperature Deviation' => ['All'],
        'Master Data' => $master,
        'Admin Settings' => ['Users', 'Approval Flows', 'SAP Connections', 'Notification Logs'],
    ]],
    ['QA Manager', ['Temperature & Humidity' => $all, 'Temperature Deviation' => $all]],
    ['QA Staff', ['Temperature & Humidity' => ['All'], 'Temperature Deviation' => ['All']]],
]);

it('renders the layout with the menu, profile and log out', function () {
    $this->actingAs(uiUser('Admin', ['name' => 'Budi Santoso']));

    $this->withoutVite()->blade('<x-layouts.app title="Dashboard">content</x-layouts.app>')
        ->assertSee('Temperature &amp; Humidity', false)
        ->assertSee(route('filament.dashboard.resources.products.index'))
        ->assertSee(route('app.profile'))
        ->assertSee(route('app.logout'))
        ->assertSee('BS')
        ->assertDontSee('Permissions');
});

it('gives every sidebar group an icon', function () {
    $user = uiUser('Super Admin');

    expect(array_column(Navigation::for($user), 'icon', 'label'))->toBe([
        'Temperature & Humidity' => 'thermometer',
        'Temperature Deviation' => 'triangle-alert',
        'Master Data' => 'database',
        'Admin Settings' => 'settings',
    ]);

    $this->withoutVite()->actingAs($user);
    preg_match_all('/<summary>(.*?)<\/summary>/s', Blade::render('<x-app-sidebar />'), $summaries);

    expect($summaries[1])->toHaveCount(4)->each->toContain('<svg');
});
