<?php

use App\Livewire\Departments\Form;
use App\Livewire\Departments\Index;
use App\Models\Department;
use Livewire\Livewire;

beforeEach(fn () => $this->actingAs(uiUser('Admin')));

function department(string $code = 'SCM', string $name = 'Supply Chain'): Department
{
    return Department::create(['code' => $code, 'name' => $name, 'is_active' => true]);
}

it('keeps other roles out', function () {
    $this->actingAs(uiUser('QA Manager'))->get(route('app.departments.index'))
        ->assertRedirect(route('logout.403', ['next' => 1]));
});

it('lists, searches, creates and edits departments', function () {
    department();
    department('QA', 'Quality');

    Livewire::test(Index::class)->set('search', 'qual')->assertSee('Quality')->assertDontSee('Supply Chain');

    Livewire::test(Form::class)->call('save')->assertHasErrors(['data.code' => 'required', 'data.name' => 'required'])
        ->set('data.code', 'FIN')->set('data.name', 'Finance')->call('save')
        ->assertRedirect(route('app.departments.index'));

    $finance = Department::firstWhere('code', 'FIN');
    expect($finance->is_active)->toBeTrue();

    Livewire::test(Form::class, ['record' => (string) $finance->id])->assertSet('data.name', 'Finance')
        ->set('data.is_active', false)->call('save')->assertHasNoErrors();

    expect($finance->fresh()->is_active)->toBeFalse();
});

it('limits the code to three unique characters', function () {
    $department = department();

    Livewire::test(Form::class)->set('data.code', 'ABCD')->set('data.name', 'X')->call('save')->assertHasErrors(['data.code' => 'max'])
        ->set('data.code', 'SCM')->call('save')->assertHasErrors(['data.code' => 'unique']);

    Livewire::test(Form::class, ['record' => (string) $department->id])->call('save')->assertHasNoErrors();
});

it('deletes one row or the selected rows', function () {
    [$a, $b] = [department(), department('QA', 'Quality')];

    Livewire::test(Index::class)->call('delete', $a->id)->set('selected', [(string) $b->id])->call('deleteSelected');

    expect(Department::count())->toBe(0);
});

it('renders the pages and links them from the sidebar', function () {
    $department = department();

    $this->withoutVite()->get(route('app.departments.index'))->assertOk()->assertSee(route('app.departments.index'));
    $this->withoutVite()->get(route('app.departments.create'))->assertOk()->assertSee('Active');
    $this->withoutVite()->get(route('app.departments.edit', $department))->assertOk()->assertSee('Supply Chain');
});

it('rejects a list sent as the code', function () {
    Livewire::test(Form::class)->set('data.code', ['a', 'b'])->assertStatus(422);
});
