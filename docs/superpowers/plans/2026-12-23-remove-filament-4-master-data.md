# Remove Filament 4: Master Data Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Rebuild Carriers, Principals, Products, Serial Numbers, Locations and Rooms under `/next`, matching the Filament screens.

**Architecture:** The six screens differ only in columns and fields, so two abstract Livewire components (`ResourceIndex`, `ResourceForm`) with one Blade view each hold the behaviour; each resource is a small subclass that declares its columns or fields. Room temperatures on the room page are their own component.

**Tech Stack:** Livewire 4, Tailwind 4, `basecoat-css`, Pest.

**Spec:** `docs/superpowers/specs/2026-12-22-mjg-scm-remove-filament-design.md`

## Global Constraints

- No changes to database schema, models' behaviour, roles or location-based access.
- The Filament code in `app/Filament/Resources/{Carriers,Principals,Products,SerialNumbers,Locations,Rooms}` is the specification: labels, column order, default sort, search, filters and messages are copied from it. Filament stays untouched.
- Every screen: `Super Admin` and `Admin` only, checked in `boot()` with `abort_unless(..., 403)`.
- Every write runs in `DB::transaction`; deletes are per model (`->get()->each->delete()`) so cache events fire.
- Toasts through `App\Livewire\Concerns\Toasts`; new records get `(string) Str::orderedUuid()` in their UUID column.
- Reuse `x-table-pagination`, `x-sort-header`, `x-confirm-dialog`, `x-filter-popover`, `x-combobox`, `x-ui-icon`, and the `WithTable` trait.
- Tests: `vendor/bin/pest <path> --colors=never`; format with `vendor/bin/pint --dirty`; `npm run build` after Blade changes.

## Review Focus

- A duplicate serial number, internal code or principal code shows a field error, not a database error (Task 1 rule support; Tasks 2-4 tests). Filament has no unique rule for serial numbers.
- Deleting a location, room or serial number also deletes its temperature sheets and deviations; the confirm dialog says so (Tasks 4-6).
- A request that sets an undeclared field (`source`, `sap_code`, `productId`) or changes `internal_code` on edit saves nothing for it (Task 3).
- A temperature id belonging to another room is refused with 404 (Task 7).
- A temperature added from the room page gets a `roomTemperatureId`; the Filament relation manager omits it (Task 7).

## Shared interfaces

`app/Livewire/MasterData/ResourceIndex.php` (abstract; uses `Toasts`, `WithTable`):

```php
abstract protected function model(): string;          // class-string<Model>
abstract protected function title(): string;          // "Carriers"
abstract protected function singular(): string;       // "carrier"
abstract protected function routeName(): string;      // "app.carriers"
/** @return array<string, array{label: string, value: Closure(Model): mixed, search?: string, sort?: string|Builder, type?: 'text'|'boolean'|'badge'}> */
abstract protected function columns(): array;         // search: column or "relation.column"
protected function query(): Builder;                  // default: model()::query()
protected function defaultSort(Builder $query): void; // default: latest('created_at')
protected bool $viewable = false;                     // row "View" link
protected bool $rowDelete = true;                     // row "Delete" button
protected string $deleteWarning = 'This cannot be undone.';
public function delete(int $id): void;                // 404 when $rowDelete is false
public function deleteSelected(): void;
```

`app/Livewire/MasterData/ResourceForm.php` (abstract; uses `Toasts`):

```php
public ?Model $record = null;
public array $data = [];
abstract protected function model(): string;
abstract protected function singular(): string;
abstract protected function routeName(): string;
/** @return array<string, array{label: string, type: 'text'|'textarea'|'toggle'|'select'|'combobox', rules: array, options?: iterable, default?: mixed, wide?: bool, createOnly?: bool}> */
abstract protected function fields(): array;
protected string $uuidColumn;                          // "carrierId"
public function mount(?string $record = null): void;   // resolveRouteBinding, 404 if missing
public function save(): void;                          // only fields() keys; '' becomes null
```

`createOnly` fields are disabled on edit and dropped from the saved data. After save: `flashToast("<Singular> successfully created|updated")` and redirect to `{routeName}.index`.

Views: `resources/views/livewire/master-data/{index,form}.blade.php`. Routes per resource: `/{slug}`, `/{slug}/create`, `/{slug}/{record}/edit`, named `app.{slug}.{index,create,edit}`, inside the `password.changed` group. In `app/Support/Navigation.php` change that resource's entry to `app.{slug}.index`.

---

### Task 1: Shared list and form, with Carriers

**Files:**
- Create: `app/Livewire/MasterData/{ResourceIndex,ResourceForm}.php`, the two views, `app/Livewire/Carriers/{Index,Form}.php`
- Modify: `routes/web.php`, `app/Support/Navigation.php`, `resources/views/components/combobox.blade.php` (show `@error` for a passed `error` key)
- Test: `tests/Feature/Ui/CarrierTest.php`

Carriers: columns Name (sort, search), Active (boolean). Fields `name` (required, max:255), `is_active` (toggle, default true).

- [ ] **Step 1: Write the failing test**

```php
use App\Livewire\Carriers\{Form, Index};
use App\Models\Carrier;
use Livewire\Livewire;

beforeEach(fn () => $this->actingAs(uiUser('Admin')));

it('keeps other roles out', function () {
    $this->actingAs(uiUser('QA Manager'))->get(route('app.carriers.index'))
        ->assertRedirect(route('logout.403', ['next' => 1]));
});

it('lists, searches, creates and edits carriers', function () {
    Carrier::factory()->create(['name' => 'Alpha Cargo']);
    Carrier::factory()->create(['name' => 'Beta Freight']);

    Livewire::test(Index::class)->set('search', 'Beta')->assertSee('Beta Freight')->assertDontSee('Alpha Cargo');

    Livewire::test(Form::class)->call('save')->assertHasErrors(['data.name' => 'required']);
    Livewire::test(Form::class)->set('data.name', 'Gamma')->call('save')->assertRedirect(route('app.carriers.index'));

    $carrier = Carrier::firstWhere('name', 'Gamma');
    expect($carrier->is_active)->toBeTrue()->and($carrier->carrierId)->not->toBeEmpty();

    Livewire::test(Form::class, ['record' => (string) $carrier->id])
        ->assertSet('data.name', 'Gamma')->set('data.is_active', false)->call('save');
    expect($carrier->fresh()->is_active)->toBeFalse();
});

it('deletes one row or the selected rows', function () {
    [$a, $b, $c] = Carrier::factory()->count(3)->create();

    Livewire::test(Index::class)->call('delete', $a->id)->set('selected', [(string) $b->id])->call('deleteSelected');

    expect(Carrier::pluck('id')->all())->toBe([$c->id]);
});

it('renders the pages and links them from the sidebar', function () {
    $carrier = Carrier::factory()->create();
    $this->withoutVite();

    $this->get(route('app.carriers.index'))->assertOk()->assertSee('href="'.route('app.carriers.index').'"', false);
    $this->get(route('app.carriers.create'))->assertOk()->assertSee('Active');
    $this->get(route('app.carriers.edit', $carrier))->assertOk()->assertSee($carrier->name);
});
```

- [ ] **Step 2:** `vendor/bin/pest tests/Feature/Ui/CarrierTest.php` — FAIL, classes not found.
- [ ] **Step 3:** Implement the shared interfaces above and the two Carrier subclasses.
- [ ] **Step 4:** Same command — PASS.
- [ ] **Step 5:** Commit `feat(ui): rebuild carriers on a shared master data list and form`.

### Task 2: Principals and their SAP pull

**Files:** Create `app/Livewire/Principals/{Index,Form}.php`; modify routes, Navigation; test `tests/Feature/Ui/PrincipalTest.php`.

Columns Code, Name (both sort, search), Active. Fields `code` (required, unique ignoring self, max:255), `name` (required), `is_active`.

Index adds "Pull from SAP" (icon `refresh-cw`, confirm dialog, text: "Import principals and their products from the active SAP HANA connection. Existing manual records are kept.") calling `pullFromSap(): void` → `app(ProductImportService::class)->importPrincipals()`. Toasts: exception → `failed` "SAP import failed" with the message; `isEmpty()` → `warning` "Nothing imported" / "SAP import is disabled or returned no rows."; else "SAP import finished" / "{created} created, {updated} updated.". The index view takes an optional `$actions` partial name for header buttons.

- [ ] **Step 1: Failing tests** — `'refuses a duplicate code'` (`assertHasErrors(['data.code' => 'unique'])`, and saving a record with its own code passes); `'says so when SAP import is disabled'` (`config(['sap.enabled' => false])`, `call('pullFromSap')->assertDispatched('toast', message: 'Nothing imported')`).
- [ ] **Step 2:** Run — FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run — PASS.
- [ ] **Step 5:** Commit `feat(ui): rebuild principals with SAP pull`.

### Task 3: Products

**Files:** Create `app/Livewire/Products/{Index,Form}.php`; modify routes, Navigation; test `tests/Feature/Ui/ProductTest.php`.

Columns: Internal Code (sort, search), Description (sort, search, `Str::limit(.., 50)`), Principal (`principal.name`, sort, search), UoM (sort), Source (badge, `->label()`), Active.
Filter popover "Source" (`ProductSource` options), applied on "Apply Filter", with `resetFilters()` and count badge as on the temperature lists.
Fields: `internal_code` (required, unique, createOnly), `principal_id` (combobox, nullable, exists:principals), `description` (textarea, required, wide), `part_no` (nullable), `uom` (required), `storage_requirement` (combobox over `StorageRequirement`, label()), `is_active`.
"Pull from SAP" text: "Import products and principals from the active SAP HANA connection. Existing manual products are kept unless forced." `pullFromSap()`: `! config('sap.enabled')` → warning "SAP import is disabled" / "Set SAP_IMPORT_ENABLED=true to pull from SAP."; else `ImportSapProductsJob::dispatch()` and info "SAP import started" / "Products are importing in the background and may take a few minutes. Refresh this page to see them.".

- [ ] **Step 1: Failing tests**
  - `'creates a manual product'`: saved `source` is `ProductSource::MANUAL`, empty `part_no` stored as null.
  - `'refuses a duplicate internal code'`.
  - `'ignores a changed internal code and undeclared fields'`: edit, `set('data.internal_code', 'NEW')->set('data.source', 'sap')->set('data.sap_code', 'X')->call('save')` leaves all three unchanged.
  - `'filters by source'`.
  - `'queues the SAP import only when enabled'` with `Queue::fake()`: `assertNothingPushed()` when disabled, `assertPushed(ImportSapProductsJob::class)` when enabled.
- [ ] **Step 2:** Run — FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run — PASS.
- [ ] **Step 5:** Commit `feat(ui): rebuild products with source filter and SAP pull`.

### Task 4: Serial Numbers

**Files:** Create `app/Livewire/SerialNumbers/{Index,Form}.php`; modify routes, Navigation; test `tests/Feature/Ui/SerialNumberTest.php`.

Columns Room (`room.room_name`), Serial Number (both sort, search). Fields `room_id` (combobox, required, exists:rooms), `serial_number` (required, unique ignoring self, max:255). `$deleteWarning = 'Temperature sheets and deviations that use it are deleted too.'`

- [ ] **Step 1: Failing tests** — `'creates a serial number and refuses a duplicate'`; `'sorts and searches by room name'`; `'warns about linked records before deleting'` (`assertSee` the warning).
- [ ] **Step 2:** Run — FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run — PASS.
- [ ] **Step 5:** Commit `feat(ui): rebuild serial numbers`.

### Task 5: Locations and location view

**Files:** Create `app/Livewire/Locations/{Index,Form,Show}.php`, `resources/views/livewire/locations/show.blade.php`; modify routes (add `app.locations.show`), Navigation; test `tests/Feature/Ui/LocationTest.php`.

Columns Location Code, Location Name (search only). Default sort `location_name` desc. `$viewable = true`, `$rowDelete = false`. Fields `location_name` (required, wide), `location_code` (nullable, max:3); UUID column `locationId`, which is also the route key. `$deleteWarning = 'Its rooms, temperature sheets, deviations and receipts are deleted too.'` Show page: both values read-only plus "Edit".

- [ ] **Step 1: Failing tests** — `'creates a location with a code of up to 3 characters'` (4 characters → `assertHasErrors(['data.location_code' => 'max'])`); `'views and edits by locationId'` (GET show and edit return 200); `'has no row delete but deletes selected'` (`call('delete', $id)->assertStatus(404)`).
- [ ] **Step 2:** Run — FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run — PASS.
- [ ] **Step 5:** Commit `feat(ui): rebuild locations`.

### Task 6: Rooms and room view

**Files:** Create `app/Livewire/Rooms/{Index,Form,Show}.php`, `resources/views/livewire/rooms/show.blade.php`; modify routes (add `app.rooms.show`), Navigation; test `tests/Feature/Ui/RoomTest.php`.

Columns Room Name, Location (`location.location_name`), both sort and search. `$viewable = true`, `$rowDelete = false`. Fields `location_id` (select, required, exists:locations), `room_name` (required); UUID column `roomId`. `$deleteWarning = 'Its serial numbers, temperature standards, sheets and deviations are deleted too.'`

- [ ] **Step 1: Failing tests** — `'creates, views and edits a room'`; `'searches by location name'`; `'deletes selected rooms'`.
- [ ] **Step 2:** Run — FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run — PASS.
- [ ] **Step 5:** Commit `feat(ui): rebuild rooms`.

### Task 7: Temperature standards on the room page

**Files:** Create `app/Livewire/Rooms/Temperatures.php`, `resources/views/livewire/rooms/temperatures.blade.php`; embed `<livewire:rooms.temperatures :room="$record" />` in the room show and edit pages; test `tests/Feature/Ui/RoomTemperaturesPanelTest.php`.

**Interface:** `mount(Room $room)`; `#[Locked] public Room $room`; `public ?int $editing`; `public $temperature_start, $temperature_end`; `create()`, `edit(int $id)`, `save()`, `delete(int $id)`, `deleteSelected()`. Ids are always looked up through `$this->room->roomTemperatures()`.
Columns Temperature Start, Temperature End (with `°C`), Created At, Updated At (last two sortable), row Edit and Delete, bulk delete, "New room temperature". The form is an inline block under the heading, shown after `create()` or `edit()`. Delete warning: "Temperature sheets and deviations that use it are deleted too."

- [ ] **Step 1: Failing tests**
  - `'adds and edits a standard for this room'`: after `create()`, set 2 and 8, `save()`: one row with `room_id` of this room and a non-empty `roomTemperatureId`.
  - `'refuses another room\'s standard'`: `edit`, `delete` with a foreign id → 404; `set('selected', [foreignId])->call('deleteSelected')` keeps it.
  - `'keeps other roles out'`.
- [ ] **Step 2:** Run — FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run — PASS.
- [ ] **Step 5:** Commit `feat(ui): manage temperature standards on the room page`.

---

### After the tasks

Browser check at 1440px and 390px (combobox and toggle submit, row delete dialog, room page panel), full suite against the 17 known failures, then one fresh reviewer on the whole part.

## What follows

- Part 5: Users, Roles, Permissions, Departments, Approval Flows, Notification Settings, Notification Logs, SAP Connections.
- Part 6: move the new UI to `/dashboard`, remove the incoming receipt screens and Filament.
