<?php

use App\Support\Navigation;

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
