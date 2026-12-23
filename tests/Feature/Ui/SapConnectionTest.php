<?php

use App\Livewire\SapConnections\Form;
use App\Livewire\SapConnections\Index;
use App\Livewire\SapConnections\Show;
use App\Models\SapConnection;
use App\Services\Sap\SapConnectionTester;
use Livewire\Livewire;

beforeEach(fn () => $this->actingAs(uiUser('Admin')));

function connection(array $attributes = []): SapConnection
{
    return SapConnection::create([
        'name' => fake()->unique()->word(), 'driver' => 'mysql', 'host' => 'db.local', 'port' => 3306,
        'username' => 'reader', 'password' => 'top-secret-pass', ...$attributes,
    ]);
}

it('is closed to other roles', function (string $component) {
    $this->actingAs(uiUser('QA Staff'));

    Livewire::test($component, ['record' => (string) connection()->id])->assertForbidden();
})->with(['list' => Index::class, 'form' => Form::class, 'view' => Show::class]);

it('creates a connection and follows the driver with the port', function () {
    Livewire::test(Form::class)->assertSet('data.driver', 'mysql')->assertSet('data.port', 3306)
        ->set('data.driver', 'sqlsrv')->assertSet('data.port', 1433)
        ->set('data.driver', 'hana')->assertSet('data.port', 30015)
        ->set('data.name', 'Main')->set('data.host', 'sap.local')->set('data.username', 'reader')
        ->set('data.password', 'first-pass')->call('save')->assertRedirect(route('app.sap-connections.index'));

    $record = SapConnection::where('name', 'Main')->sole();
    expect($record->password)->toBe('first-pass')->and($record->is_active)->toBeFalse()->and($record->database)->toBeNull();

    Livewire::test(Form::class)->set('data.name', 'Main')->call('save')->assertHasErrors(['data.name' => 'unique']);
});

it('never sends the stored password and keeps it when left blank', function () {
    $record = connection(['name' => 'Kept']);

    Livewire::test(Form::class, ['record' => (string) $record->id])->assertSet('data.password', null)
        ->assertDontSee('top-secret-pass')->set('data.host', 'new.host')->call('save')->assertHasNoErrors();

    expect($record->fresh())->password->toBe('top-secret-pass')->host->toBe('new.host');

    Livewire::test(Form::class, ['record' => (string) $record->id])->set('data.password', 'changed')->call('save');
    expect($record->fresh()->password)->toBe('changed');
});

it('reports the result of a connection test', function () {
    $record = connection();
    $this->mock(SapConnectionTester::class)->shouldReceive('test')
        ->andReturn('Connected. Server version: 8', 'Connected. Server version: 8')
        ->getMock();

    Livewire::test(Index::class)->call('test', $record->id)->assertDispatched('toast', message: 'Connection successful');
    Livewire::test(Show::class, ['record' => (string) $record->id])->call('test')->assertDispatched('toast', message: 'Connection successful');
});

it('reports a failed connection test', function () {
    $record = connection();
    $this->mock(SapConnectionTester::class)->shouldReceive('test')->andThrow(new RuntimeException('refused'));

    Livewire::test(Index::class)->call('test', $record->id)->assertDispatched('toast', message: 'Connection failed', body: 'refused', type: 'failed');
});

it('lists, views with a masked password and deletes', function () {
    $record = connection(['name' => 'Alpha', 'host' => 'alpha.host']);
    connection(['name' => 'Beta', 'host' => 'beta.host']);

    $this->withoutVite()->get(route('app.sap-connections.index'))->assertOk()
        ->assertSee('href="'.route('app.sap-connections.index').'"', false)->assertSee('never tested')->assertDontSee('top-secret-pass');
    $this->get(route('app.sap-connections.show', $record))->assertOk()->assertSee('alpha.host')
        ->assertSee('••••••••')->assertDontSee('top-secret-pass')->assertSee('Test Connection');

    Livewire::test(Index::class)->set('search', 'beta')->assertSee('beta.host')->assertDontSee('alpha.host')
        ->call('delete', $record->id);
    expect(SapConnection::find($record->id))->toBeNull();
});
