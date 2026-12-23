<?php

use App\Enums\ProductSource;
use App\Jobs\ImportSapProductsJob;
use App\Livewire\Products\Form;
use App\Livewire\Products\Index;
use App\Models\Product;
use Illuminate\Support\Facades\Queue;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(fn () => $this->actingAs(uiUser('Admin')));

function newProduct(): Testable
{
    return Livewire::test(Form::class)->set('data.internal_code', 'INT-1')
        ->set('data.description', 'Reagent kit')->set('data.uom', 'PCS');
}

it('creates a manual product', function () {
    newProduct()->set('data.part_no', '')->call('save')->assertHasNoErrors();

    $product = Product::firstWhere('internal_code', 'INT-1');
    expect($product->source)->toBe(ProductSource::MANUAL)
        ->and($product->part_no)->toBeNull()->and($product->productId)->not->toBeEmpty();
});

it('refuses a duplicate internal code', function () {
    Product::factory()->create(['internal_code' => 'INT-1']);

    newProduct()->call('save')->assertHasErrors(['data.internal_code' => 'unique']);
});

it('ignores a changed internal code and undeclared fields', function () {
    $product = Product::factory()->create(['internal_code' => 'OLD']);

    Livewire::test(Form::class, ['record' => (string) $product->id])
        ->set('data.internal_code', 'NEW')->set('data.source', 'sap')->set('data.sap_code', 'X')
        ->call('save')->assertHasNoErrors();

    expect($product->fresh())->internal_code->toBe('OLD')->source->toBe(ProductSource::MANUAL)->sap_code->toBeNull();
});

it('filters by source once applied', function () {
    Product::factory()->create(['description' => 'From SAP', 'source' => 'sap']);
    Product::factory()->create(['description' => 'Typed by hand', 'source' => 'manual']);

    Livewire::test(Index::class)->set('pendingSource', 'sap')->assertSee('Typed by hand')
        ->call('applyFilters')->assertSee('From SAP')->assertDontSee('Typed by hand')
        ->assertSeeHtml('data-filter-count="1"')
        ->call('resetFilters')->assertSee('Typed by hand');
});

it('queues the SAP import only when enabled', function () {
    Queue::fake();
    config(['sap.enabled' => false]);
    Livewire::test(Index::class)->call('pullFromSap')->assertDispatched('toast', message: 'SAP import is disabled');
    Queue::assertNothingPushed();

    config(['sap.enabled' => true]);
    Livewire::test(Index::class)->call('pullFromSap')->assertDispatched('toast', message: 'SAP import started');
    Queue::assertPushed(ImportSapProductsJob::class);
});

it('warns that deleting a product removes receipt history', function () {
    Product::factory()->create();

    Livewire::test(Index::class)
        ->assertSee('Its stock batches and the incoming receipt lines that use it are deleted too.');
});
