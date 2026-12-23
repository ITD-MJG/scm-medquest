<?php

use App\Livewire\ApprovalFlows\Form;
use App\Livewire\ApprovalFlows\Index;
use App\Livewire\ApprovalFlows\Steps;
use App\Models\ApprovalFlow;
use App\Models\ApprovalFlowStep;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    ApprovalFlow::query()->whereNotNull('id')->delete();
    $this->actingAs(uiUser('Admin'));
});

function flow(array $attributes = []): ApprovalFlow
{
    return ApprovalFlow::create(['name' => 'Receiving', 'model_type' => 'incoming_receipt', 'is_active' => false, ...$attributes]);
}

function step(ApprovalFlow $flow, int $sequence = 1, string $label = 'Check'): ApprovalFlowStep
{
    return $flow->steps()->create(['sequence' => $sequence, 'label' => $label, 'role_name' => 'Admin']);
}

it('is closed to other roles', function (string $component) {
    $this->actingAs(uiUser('QA Staff'));

    Livewire::test($component, ['record' => (string) flow()->id, 'flow' => flow(['model_type' => 'incoming_receipt_grifols'])])->assertForbidden();
})->with(['list' => Index::class, 'form' => Form::class, 'steps' => Steps::class]);

it('creates a flow once per document type', function () {
    Livewire::test(Form::class)->assertSet('data.is_active', false)
        ->set('data.name', 'Receiving')->set('data.model_type', 'incoming_receipt')->set('data.is_active', true)
        ->call('save')->assertRedirect(route('app.approval-flows.index'));

    expect(ApprovalFlow::sole()->is_active)->toBeTrue();

    Livewire::test(Form::class)->set('data.name', 'Again')->set('data.model_type', 'incoming_receipt')->call('save')
        ->assertHasErrors(['data.model_type' => 'unique']);
    Livewire::test(Form::class)->set('data.name', 'Bad')->set('data.model_type', 'other')->call('save')
        ->assertHasErrors(['data.model_type' => 'in']);
});

it('deletes a flow unless it is in use', function () {
    $used = flow(['name' => 'Used']);
    $used->instances()->create(['model_type' => 'x', 'model_id' => 1, 'current_sequence' => 1, 'status' => 'pending']);
    $free = flow(['name' => 'Free', 'model_type' => 'incoming_receipt_grifols']);

    Livewire::test(Index::class)->assertSee('Used')->assertSee('Incoming Receipt (Grifols)')
        ->call('delete', $used->id)->assertDispatched('toast', message: 'Not deleted')
        ->call('delete', $free->id);

    expect($used->fresh())->not->toBeNull()->and($free->fresh())->toBeNull();
});

it('adds, edits and deletes steps', function () {
    $flow = flow();
    step($flow, 1);
    Role::findOrCreate('QA Manager');

    $steps = Livewire::test(Steps::class, ['flow' => $flow])->call('create')->assertSet('sequence', 2)
        ->call('save')->assertHasErrors(['label' => 'required', 'role_name' => 'required'])
        ->set('label', 'QA sign')->set('role_name', 'QA Manager')->call('save')->assertHasNoErrors();
    $added = $flow->steps()->where('label', 'QA sign')->sole();
    expect($added->sequence)->toBe(2);

    $steps->call('create')->set('label', 'Dup')->set('role_name', 'QA Manager')->set('sequence', 1)
        ->call('save')->assertHasErrors(['sequence' => 'unique'])
        ->set('sequence', 0)->call('save')->assertHasErrors(['sequence' => 'min']);

    $steps->call('edit', $added->id)->assertSet('label', 'QA sign')->set('label', 'Renamed')->call('save')->assertHasNoErrors();
    expect($added->fresh()->label)->toBe('Renamed');

    $steps->set('search', 'renam')->assertSee('Renamed')->assertDontSee('Check')->call('delete', $added->id);
    $steps->set('search', '')->set('selected', [(string) $flow->steps()->value('id')])->call('deleteSelected');
    expect($flow->steps()->count())->toBe(0);
});

it('keeps another flow\'s steps out of reach', function () {
    $foreign = step(flow(['model_type' => 'incoming_receipt_grifols']));
    $flow = flow();

    Livewire::test(Steps::class, ['flow' => $flow])->call('edit', $foreign->id)->assertNotFound();
    Livewire::test(Steps::class, ['flow' => $flow])->call('delete', $foreign->id)->assertNotFound();
    Livewire::test(Steps::class, ['flow' => $flow])->set('selected', [(string) $foreign->id])->call('deleteSelected');

    expect($foreign->fresh())->not->toBeNull();
});

it('renders the pages with the steps on the edit page', function () {
    $flow = flow();

    $this->withoutVite()->get(route('app.approval-flows.index'))->assertOk()
        ->assertSee('href="'.route('app.approval-flows.index').'"', false);
    $this->get(route('app.approval-flows.create'))->assertOk()->assertDontSee('New step');
    $this->get(route('app.approval-flows.edit', $flow))->assertOk()->assertSee('New step');
});
