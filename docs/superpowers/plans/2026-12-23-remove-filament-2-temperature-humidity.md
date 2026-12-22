# Remove Filament, Part 2: Temperature & Humidity Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Rebuild Room Temperatures and Temperature & Humidity (lists, form, view, sign-off, Excel and PDF export) in Livewire + Basecoat under `/next`.

**Architecture:** One Livewire class per screen, one Blade view each. Rules used by several screens (access scope, time windows, sign-off, deviation detection) live in small classes under `app/Support/Temperature/`, so screens only render and call them. Models, exports, the PDF job, print views, emails and schema are reused as they are.

**Tech Stack:** Laravel 13, Livewire 4, Basecoat 1.4.9, Tailwind 4, Pest, Maatwebsite Excel.

**Spec:** `docs/superpowers/specs/2026-12-22-mjg-scm-remove-filament-design.md`

**Parity source (read before each task):** `app/Filament/Resources/RoomTemperatures/`, `app/Filament/Resources/TemperatureHumidities/`, `app/Filament/Concerns/StartsPdfExport.php`, `app/Filament/Widgets/PdfExportStatus.php`. Columns, labels, messages, role lists and conditionals are copied from there. Where this plan and that code differ and the difference is not listed under "Changes from Filament", the code wins.

## Global Constraints

- New screens run under `/next`, route names `app.*`, inside the existing `['auth', 'auth.session', 'account.active', 'password.changed']` group. Filament stays working.
- No change to PDFs, Excel exports, notification emails, roles, location-based access or database schema.
- List screens: same columns, search, sorting, filters, default sort, row and bulk actions, pagination (page sizes 10, 20, 50, 100; default 10; paginator above and below) and role visibility.
- Forms: same sections, field order, labels, defaults, validation, conditionals and permissions.
- Timezones unchanged: entry windows and signatures use `Asia/Jakarta`; date defaults and the "today" check for row Edit/Delete use the app timezone (UTC).
- Writes run in a DB transaction; every action reports with a toast; destructive and signing actions ask to confirm.
- Every Livewire action re-checks role and location scope on the server. A record outside the user's scope is a 404.
- Run tests with `vendor/bin/pest <path> --colors=never`. The full suite has 17 known failures; add none.

## Changes from Filament

1. **Room options** on the form list the rooms of the *selected* location. Filament lists the signed-in user's location, so an admin without a location gets no rooms.
2. **Closed time slots** are refused by the server. Filament only greys the inputs.
3. **Room temperature IDs:** the new form sets `roomTemperatureId`. Filament never sets it, though the column is required.
4. **Database notifications** are not written. The panel has the bell switched off, so nobody sees them.
5. **Signatures are not overwritten.** Filament's view page still offers "Mark as Reviewed" on a reviewed sheet, and a second press replaces the name. The new button does nothing once signed.

Kept as is, although loose: anyone who can see the All list can bulk delete from it, and the edit page has no role or date check (only the row button does).

## Review Focus

1. Saving a sheet after a slot's window closed: the untouched earlier readings and their signatures survive, with no error (Task 3).
2. A crafted record ID or location ID from another site, in a bulk action, export or form: nothing is changed or exported (Tasks 2–7).
3. A reading of `0` or a negative temperature (freezers): saved and shown as a value, and counted for sign-off (Tasks 2, 3).
4. Changing the location after choosing a room: room, serial number and temperature standard are cleared (Task 3).
5. A second press of a sign-off button, or a sheet signed by someone else meanwhile: the first signature is kept (Task 2).

## File Structure

| Path | Responsibility |
|---|---|
| `app/Livewire/Concerns/WithTable.php` | search, sort, page size, row selection |
| `app/Livewire/Concerns/Toasts.php` | `toast()` event and flash |
| `app/Livewire/RoomTemperatures/{Index,Form}.php` | Room Temperatures |
| `app/Support/Temperature/SheetAccess.php` | who sees and may act on which sheet |
| `app/Support/Temperature/SheetSignoff.php` | review / acknowledge |
| `app/Support/Temperature/TimeWindow.php` | entry windows and current-slot deviation |
| `app/Support/Temperature/SheetCells.php` | per-slot display data for lists |
| `app/Livewire/TemperatureHumidities/{Index,Pending,Form,Show,Export}.php` | screens |
| `app/Livewire/PdfExportStatus.php` | background PDF status and preview |
| `resources/views/components/{table-pagination,sort-header,confirm-dialog,toaster}.blade.php` | shared UI |
| `resources/views/livewire/...` | one view per screen |
| `tests/Feature/Ui/{RoomTemperatureTest,SheetViewTest,SheetFormTest,SheetListTest,SheetPendingTest,SheetExcelExportTest,SheetPdfExportTest}.php` | tests |

---

### Task 1: Shared list pieces and Room Temperatures

**Files:**
- Create: `app/Livewire/Concerns/{WithTable,Toasts}.php`, `app/Livewire/RoomTemperatures/{Index,Form}.php`, their views, `resources/views/components/{table-pagination,sort-header,confirm-dialog,toaster}.blade.php`
- Modify: `routes/web.php`, `app/Support/Navigation.php`, `resources/views/components/layouts/app.blade.php`, `resources/js/app.js`
- Test: `tests/Feature/Ui/RoomTemperatureTest.php`

**Interfaces:**
- Produces:
  - `trait WithTable`: `public string $search`, `$sortColumn`, `$sortDirection`; `public int $perPage = 10`; `public array $selected`; `sortBy(string $column): void`; changing search, filters or page size resets the page and selection.
  - `trait Toasts`: `toast(string $message, string $type = 'success', ?string $body = null): void`, types `success|failed|warning|info`; dispatches browser event `toast`. `flashToast(...)` with the same arguments for redirects.
  - `<x-table-pagination :paginator :per-page />`, `<x-sort-header label column sort-column sort-direction />`, `<x-confirm-dialog>` (native `<dialog>`, confirms a named Livewire action).
  - `Navigation::for()`: an item's route may be a full route name starting `app.`; its `active` pattern is that name's prefix `.*`.
- Routes: `app.room-temperatures.index|create|edit` at `/next/room-temperatures`, `/create`, `/{roomTemperature}/edit`.

Copy `table-pagination` and `sort-header` from `/home/rizkydhani/www/projects/mjg-scm-incoming/resources/views/components/`, using `<x-ui-icon>`.

- [ ] **Step 1: Write the failing tests**

```php
it('logs out anyone but Super Admin and Admin', function () {
    $this->actingAs(uiUser('QA Manager'))->get(route('app.room-temperatures.index'))
        ->assertRedirect(route('logout.403', ['next' => 1]));
});

it('lists, searches and sorts by room and range', function () {
    // two records: rooms 'Alpha' (2..8) and 'Beta' (-25..-15)
    Livewire::actingAs(uiUser('Admin'))->test(Index::class)
        ->assertSee('2°C to 8°C')
        ->set('search', 'Beta')->assertSee('Beta')->assertDontSee('Alpha');
});

it('creates a standard with its own id', function () {
    Livewire::actingAs(uiUser('Admin'))->test(Form::class)
        ->set('room_id', $room->id)->set('temperature_start', '2')->set('temperature_end', '8')
        ->call('save')->assertRedirect(route('app.room-temperatures.index'));
    expect(RoomTemperature::sole()->roomTemperatureId)->not->toBeEmpty();
});

it('requires a room and numeric limits', function () {
    Livewire::actingAs(uiUser('Admin'))->test(Form::class)
        ->set('temperature_start', 'abc')->call('save')
        ->assertHasErrors(['room_id', 'temperature_start', 'temperature_end']);
});

it('updates, deletes and bulk deletes', function () { /* edit page save + header delete; Index bulk delete; assert model counts */ });
```

- [ ] **Step 2: Run, expect FAIL** (`vendor/bin/pest tests/Feature/Ui/RoomTemperatureTest.php --colors=never`)
- [ ] **Step 3: Implement.** `Form` handles both create and edit; section "Room Temperature", 3 columns; labels "Room", "Temperature Start (°C)", "Temperature End (°C)". The toaster listens for `toast` and builds the existing toast markup.
- [ ] **Step 4: Run, expect PASS**, then `npm run build`.
- [ ] **Step 5: Commit** `feat(ui): add room temperatures and shared list components`

---

### Task 2: Sheet access, sign-off and view page

**Files:**
- Create: `app/Support/Temperature/{SheetAccess,SheetSignoff}.php`, `app/Livewire/TemperatureHumidities/Show.php` + view
- Modify: `routes/web.php`, `resources/views/livewire/dashboard.blade.php` (view link), `tests/Feature/Ui/DashboardTest.php`
- Test: `tests/Feature/Ui/SheetViewTest.php`

**Interfaces:**
- Produces:
  - `SheetAccess::query(User $user): Builder` (the location scope of `HasLocationBasedAccess::applyLocationFilter`)
  - `SheetAccess::locationIds(User $user): array` (the form's `getAccessibleLocationIdsForTemperature`; empty means unrestricted)
  - `SheetAccess::canRowModify(User $user, TemperatureHumidity $sheet): bool` (Super Admin, or `date` is today and Supply Chain Officer/Security)
  - `SheetSignoff::REVIEWERS = ['Super Admin', 'Supply Chain Manager']`, `ACKNOWLEDGERS = ['Super Admin', 'QA Manager']`
  - `SheetSignoff::isReadyToSign(TemperatureHumidity $sheet): bool` (time and temp for 0800, 1100, 1400, 1700 all non-null)
  - `SheetSignoff::review(TemperatureHumidity $sheet, User $user): bool`, `acknowledge(...)`: same; false when already signed
- Route: `app.temperature-humidities.show` at `/next/temperature-humidities/{sheet}`, resolved through `SheetAccess::query`.

- [ ] **Step 1: Write the failing tests**

```php
it('hides a sheet from another location', function () {
    $this->actingAs(uiUser('Security', ['location_id' => $here->id]))
        ->get(route('app.temperature-humidities.show', $elsewhere))->assertNotFound();
});

it('shows the four sections and eight slots', function () {
    Livewire::actingAs(uiUser('Super Admin'))->test(Show::class, ['sheet' => $sheet])
        ->assertSeeInOrder(['Date & Period', 'Reviewed & Acknowledged', 'Location & Storage Temperature Standards', 'Time Range', '02:00', '23:00']);
});

it('signs as review with initial and Jakarta date', function () {
    $this->travelTo(Carbon::parse('2026-12-23 20:00', 'UTC')); // 24 Dec in Jakarta
    Livewire::actingAs(uiUser('Supply Chain Manager', ['initial' => 'SCM']))->test(Show::class, ['sheet' => $sheet])->call('review');
    expect($sheet->refresh()->reviewed_by)->toBe('SCM 24 DEC 2026')->and($sheet->is_reviewed)->toBeTruthy();
});

it('keeps the first signature on a second press', function () { /* call review twice as two users; reviewed_by unchanged */ });

it('offers signing for a freezer reading of 0', function () { /* temp_0800..1700 = 0 -> isReadyToSign true */ });

it('refuses signing by other roles or before the four day readings', function () { /* Security: assertForbidden; missing temp_1400: no change */ });
```

- [ ] **Step 2: Run, expect FAIL**
- [ ] **Step 3: Implement.** Header actions as in `ViewTemperatureHumidity`: Edit (Super Admin, Supply Chain Officer, Security; no date check), "View Deviations" (first deviation, Filament route until Part 3), "Mark as Reviewed", "Mark as Acknowledged". Both signing buttons require `is_acknowledged == false` and `isReadyToSign`. Toasts "Marked as reviewed successfully by {name}." / "Marked as acknowledged successfully by {name}.". The Edit button appears once Task 3 adds its route.
- [ ] **Step 4: Run, expect PASS** (include `DashboardTest.php`)
- [ ] **Step 5: Commit** `feat(ui): add temperature sheet view and sign-off`

---

### Task 3: Create and edit form

**Files:**
- Create: `app/Support/Temperature/TimeWindow.php`, `app/Livewire/TemperatureHumidities/Form.php` + view
- Modify: `routes/web.php`, `show` view (Edit button)
- Test: `tests/Feature/Ui/SheetFormTest.php`

**Interfaces:**
- Consumes: `SheetAccess`, `SheetSignoff`, `Toasts`.
- Produces:
  - `TimeWindow::isOpen(string $slot, User $user): bool` (Super Admin, or Jakarta time in `[HH:00:00, HH:30:59)`)
  - `TimeWindow::currentDeviation(TemperatureHumidity $sheet): ?array{time: ?string, temperature: float}` (slot containing now, `HH:00:00`–`HH:30:59` inclusive, with a non-null temp outside the room standard; `time` formatted `H:i`)
- Routes: `app.temperature-humidities.create`, `.edit` (`/{sheet}/edit`, scoped). Declare `create` before `show`.

- [ ] **Step 1: Write the failing tests**

```php
beforeEach(fn () => $this->travelTo(Carbon::parse('2026-12-23 08:10', 'Asia/Jakarta')));

it('lists rooms, serials and standards of the chosen location only', function () { /* admin without location_id picks a location and sees its rooms */ });
it('clears room, serial and standard when the location changes', function () {});
it('defaults the location except for the four manager roles', function () {});

it('creates a sheet and signs the open slot', function () {
    // Security: time_0800 08:05, temp_0800 5, rh_0800 60
    expect($sheet->pic_0800)->toBe('SEC 23 DEC 2026');
});

it('refuses a reading for a closed slot', function () {
    // Security sets temp_1100 -> assertHasErrors('temp_1100'); nothing saved
});

it('keeps earlier readings when saving later', function () {
    // saved at 08:10, travel to 11:05, edit and add 11:00: temp_0800, pic_0800 unchanged, no errors
});

it('accepts 0 and negative temperatures, rejects over 100', function () {});
it('warns, without blocking, when the room already has a sheet today', function () {});

it('sends an out-of-range current reading to the deviation form', function () {
    // temp_0800 12 with standard 2..8
    ->assertRedirect(route('filament.dashboard.resources.temperature-deviations.create', [
        'temp_id' => $sheet->id, 'location_id' => ..., 'room_id' => ..., 'room_temperature_id' => ...,
        'serial_number_id' => ..., 'time' => '08:00', 'temperature_deviation' => 12,
    ]));
});

it('does not redirect Super Admin on create but does on edit', function () {});
it('rejects a room that is not in the chosen location', function () {});
it('returns 404 when editing another location\'s sheet', function () {});
```

- [ ] **Step 2: Run, expect FAIL**
- [ ] **Step 3: Implement.** Sections and order as the resource: "Date & Period" (Date default today; Period, a month input saved as the 1st), "Location & Storage Temperature Standards" (Location, Room, Serial Number, Room Temperature Standards; each disabled until its parent is chosen), "Time" with eight sub-sections (Time, Temperature °C, Humidity %; step `0.01`; read-only when the slot is closed). Server rule: in a closed slot, a value differing from the stored one (null on create) is a validation error. Times compare as `H:i`. Edit header actions "Mark as Reviewed"/"Mark as Acknowledged" by role only, as in `EditTemperatureHumidity` (no readiness condition), through `SheetSignoff`. The Security/Supply Chain Officer duplicate-data warning belongs to the list (Task 4). On edit, the deviation redirect passes `temp_id, location_id, time, temperature_deviation` as Filament does, plus `room_id, room_temperature_id, serial_number_id` so the deviation form is prefilled.
- [ ] **Step 4: Run, expect PASS**
- [ ] **Step 5: Commit** `feat(ui): add temperature sheet form`

---

### Task 4: All list

**Files:**
- Create: `app/Support/Temperature/SheetCells.php`, `app/Livewire/TemperatureHumidities/Index.php` + view
- Modify: `routes/web.php`, `Navigation.php`, dashboard view
- Test: `tests/Feature/Ui/SheetListTest.php`

**Interfaces:**
- Consumes: `SheetAccess`, `WithTable`, shared components.
- Produces: `SheetCells::for(TemperatureHumidity $sheet, string $slot, bool $strictDeviation = false): array{time: string, temp: string, rh: string, pic: string, alert: bool, deviationUrl: ?string}`; Blade partial `livewire/temperature-humidities/_cell.blade.php`.
- Route: `app.temperature-humidities.index`, title "All Temperature & Humidity".

- [ ] **Step 1: Write the failing tests**

```php
it('shows only the user\'s location, newest date first', function () {});
it('searches date, period, room, serial number and signers', function () {});
it('filters by location then room, and by period month', function () {});
it('marks an out-of-range or deviating reading and links the deviation', function () {});
it('shows a reading of 0 as 0', function () {});
it('offers New only to Super Admin, Supply Chain Officer and Security', function () {});
it('shows the duplicate-data warning to Supply Chain Officer and Security only', function () {});
it('limits row edit and delete to Super Admin or today\'s sheet', function () {});
it('bulk deletes only sheets inside the user\'s scope', function () {
    Livewire::actingAs($user)->test(Index::class)
        ->set('selected', [(string) $mine->id, (string) $theirs->id])->call('deleteSelected');
    $this->assertModelMissing($mine);
    $this->assertModelExists($theirs);
});
```

- [ ] **Step 2: Run, expect FAIL**
- [ ] **Step 3: Implement.** Columns as the resource (Room and Serial Number hidden by default behind a column toggle), wide table scrolling inside its container. Eager load relations. Toasts "Temperature Humidity deleted successfully", "Selected Temperature Humidity deleted successfully".
- [ ] **Step 4: Run, expect PASS**
- [ ] **Step 5: Commit** `feat(ui): add temperature sheet list`

---

### Task 5: Pending Review and Pending Acknowledgement

**Files:**
- Create: `app/Livewire/TemperatureHumidities/Pending.php` + view
- Modify: `routes/web.php`, `Navigation.php`, dashboard view
- Test: `tests/Feature/Ui/SheetPendingTest.php`

**Interfaces:**
- Consumes: `SheetAccess`, `SheetSignoff`, `SheetCells` (`strictDeviation: true`), `_cell` partial.
- Produces: `Pending` with `public string $mode` (`reviewed|acknowledged`), set by route `app.temperature-humidities.reviewed` / `.acknowledged`.

- [ ] **Step 1: Write the failing tests**

```php
it('pending review lists only unreviewed sheets with every time, temp and PIC', function () {});
it('pending acknowledgement lists unacknowledged sheets with every time and temp, PIC or not', function () {});
it('signs one sheet and drops it from the list', function () {});
it('bulk signs only unsigned sheets inside scope and keeps earlier signatures', function () {});
it('warns when everything selected is already signed', function () {});
it('refuses signing by other roles', function () {});
```

- [ ] **Step 2: Run, expect FAIL**
- [ ] **Step 3: Implement.** Columns Date, Period, Location, 02:00–23:00; search date and period; no filters. Titles "Pending Review" / "Pending Acknowledgement", empty texts and toasts from the two Filament pages. As in Filament the pages open for any signed-in user; only signing is role-limited.
- [ ] **Step 4: Run, expect PASS**
- [ ] **Step 5: Commit** `feat(ui): add pending review and acknowledgement lists`

---

### Task 6: Excel exports

**Files:**
- Create: `app/Livewire/TemperatureHumidities/Export.php` + view (dialogs on the All list)
- Test: `tests/Feature/Ui/SheetExcelExportTest.php`

**Interfaces:**
- Consumes: `TemperatureHumidityExport($records, string $locationName)`, `AllLocationsTemperatureHumidityExport(array $data)`.
- Produces: `Export` with `location_id`, `room_ids`, `month_type` (`this_month|choose`), `chosen_month`; `exportExcel()`, `exportAll()`; private `sheets(): Builder` reused by Task 7.

- [ ] **Step 1: Write the failing tests** (`Excel::fake()`)

```php
it('names the file with the room when one room is chosen', function () {
    Excel::assertDownloaded('TemperatureHumidity_BIZPARK_1_COLD_STORAGE_DEC2026.xlsx');
});
it('omits the room for several rooms', function () {});
it('exports a chosen month only', function () {});
it('reports "No data is found"', function () {});
it('offers Export All Locations only to SCM or QA Manager without a location', function () {});
it('refuses a location other than the user\'s own', function () {});
```

- [ ] **Step 2: Run, expect FAIL**
- [ ] **Step 3: Implement** per `ListTemperatureHumidity`: fields, defaults, conditional "Choose Month", location options (own location if set, else all), file names.
- [ ] **Step 4: Run, expect PASS**
- [ ] **Step 5: Commit** `feat(ui): add temperature Excel exports`

---

### Task 7: PDF export, status and preview

**Files:**
- Create: `app/Livewire/PdfExportStatus.php` + view
- Modify: `Export.php` and view, All list view
- Test: `tests/Feature/Ui/SheetPdfExportTest.php`

**Interfaces:**
- Consumes: `Export::sheets()`, `ExportTemperaturePdf::dispatch($token, TemperaturePdfExport::HUMIDITY, $ids, $userId)`, route `pdf-exports.preview`.
- Produces: `Export::exportPdf()`, dispatching `pdf-export-started` with `token`; `<livewire:pdf-export-status />` (session key `pdf_exports`, reusable by Part 3).

- [ ] **Step 1: Write the failing tests** (`Queue::fake()`)

```php
it('queues the chosen sheets and starts tracking', function () {
    Queue::assertPushed(ExportTemperaturePdf::class);
    // assertDispatched('pdf-export-started')
});
it('caps at 1000 and says so', function () {});
it('opens the preview when ready and shows the failure message when failed', function () {
    // put cache 'pdf-export:{token}' ready/failed for the user, poll, assert
});
it('ignores another user\'s token', function () {});
```

- [ ] **Step 2: Run, expect FAIL**
- [ ] **Step 3: Implement** as the Filament widget: poll every 3s only while pending; "Preview PDF" dialog with filename, 75vh iframe, "Generating PDF…" overlay, Close; "Export started" info toast; "Data export limit" warning.
- [ ] **Step 4: Run, expect PASS**, then run `tests/Feature/PdfExportPreviewTest.php` and the full suite.
- [ ] **Step 5: Manual check** at 390px and 1440px, light and dark, against the testing database.
- [ ] **Step 6: Commit** `feat(ui): add temperature PDF export`
