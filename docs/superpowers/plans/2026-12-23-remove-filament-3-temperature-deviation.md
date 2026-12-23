# Remove Filament, Part 3: Temperature Deviation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Rebuild Temperature Deviation (view, create/edit, All, Pending Review, Pending Acknowledgement, Excel and PDF export) in Livewire + Basecoat under `/next`.

**Architecture:** Same shape as Part 2: one Livewire class per screen, access and sign-off rules in `app/Support/Temperature/`. Model, its notification hook, exports, PDF job, print views, emails and schema are reused as they are.

**Tech Stack:** Laravel 13, Livewire 4, Basecoat 1.4.9, Tailwind 4, Pest, Maatwebsite Excel.

**Spec:** `docs/superpowers/specs/2026-12-22-mjg-scm-remove-filament-design.md`

**Parity source (read before each task):** `app/Filament/Resources/TemperatureDeviations/`. Columns, labels, messages, role lists and conditionals are copied from there. Where this plan and that code differ and the difference is not listed under "Changes from Filament", the code wins.

## Global Constraints

- New screens run under `/next`, route names `app.*`, inside the existing `['auth', 'auth.session', 'account.active', 'password.changed']` group. Filament stays working.
- No change to PDFs, Excel exports, notification emails, roles or database schema.
- List screens: same columns, search, sorting, filters, default sort, row and bulk actions, page sizes 10, 20, 50, 100 (default 10), paginator above and below, role visibility.
- Forms: same sections, field order, labels, defaults, validation, conditionals and permissions.
- Timezones unchanged: signatures use `Asia/Jakarta`; the date default uses the app timezone (UTC).
- Writes run in a DB transaction; every action reports with a toast; destructive and signing actions ask to confirm.
- Every Livewire action re-checks role and location scope on the server. A record outside the user's scope is a 404.
- Signing is Supply Chain Manager (review) and QA Manager (acknowledge) only. Super Admin cannot sign deviations.
- Run tests with `vendor/bin/pest <path> --colors=never`. The full suite has 17 known failures; add none.

## Changes from Filament

1. **Signatures on edit.** Filament sets both "PIC (SCM)" and "Analyzed by (QA)" to whoever presses Save, so a QA edit replaces the SCM signature. New: `pic` changes only when a Supply Chain Officer or Security changes the deviation or reason; `analyzer_pic` only when QA Staff or Supervisor changes the length or risk analysis.
2. **Export locations.** Filament lets any user export any location. New: users outside the all-location roles can export only their own.
3. **Linked sheet.** Filament links a manually created deviation to the newest sheet of the day from any room, and crashes when there is none. New: the sheet named in the URL (in scope, same room), else today's newest sheet of the same room, else none.
4. **Create date** is shown read-only. Filament lets you pick one and then saves today.
5. **Required and length limits.** `temperature_deviation` is always required and numeric, length max 50, reason and risk max 255, because the columns demand it.
6. **Signatures are not overwritten**, and a signing button is hidden once that signature exists.
7. **Search** on the All list matches location and room names. Filament searches the location ID number.
8. **View link on pending lists**, replacing Filament's clickable row.

Kept as is, although loose: anyone who sees the All list can bulk delete; create and edit pages have no role check (only the buttons do); the edit page can sign before the analysis is filled.

## Review Focus

1. Creating a deviation by hand on a day with no sheet: it saves (Task 2).
2. A crafted record ID, `temp_id` or location from another site: nothing is read, changed or exported (Tasks 1–5).
3. A QA edit after an SCM entry, and the reverse: the other side's values and signature survive (Task 2).
4. A deviation of `0` or below (freezers): saved and shown as a value (Task 2).
5. A sheet signed by someone else while the list is open: a "Already reviewed/acknowledged" toast, first signature kept (Tasks 1, 4).

## File Structure

| Path | Responsibility |
|---|---|
| `app/Support/Temperature/DeviationAccess.php` | who sees which deviation |
| `app/Support/Temperature/DeviationSignoff.php` | review / acknowledge |
| `app/Livewire/TemperatureDeviations/{Show,Form,Index,Pending,Export}.php` | screens |
| `app/Livewire/Concerns/ChoosesMonth.php` | month rules and bounds, moved out of the humidity `Export` |
| `resources/views/livewire/temperature-deviations/` | one view per screen |
| `tests/Feature/Ui/Deviation{View,Form,List,Pending,Export}Test.php` | tests |

---

### Task 1: Access, sign-off and view page

**Files:**
- Create: `DeviationAccess.php`, `DeviationSignoff.php`, `TemperatureDeviations/Show.php` + view
- Modify: `routes/web.php`, `SheetCells.php`, humidity `show` view, dashboard view (row link), `SheetListTest.php`, `DashboardTest.php`
- Test: `tests/Feature/Ui/DeviationViewTest.php`

**Interfaces:**
- Produces:
  - `DeviationAccess::query(User $user): Builder` (same location scope as `SheetAccess::query`)
  - `DeviationSignoff::REVIEWER = 'Supply Chain Manager'`, `ACKNOWLEDGER = 'QA Manager'`
  - `DeviationSignoff::isReadyToSign(TemperatureDeviation $d): bool` (length and risk analysis filled)
  - `DeviationSignoff::review(TemperatureDeviation $d, User $user): bool`, `acknowledge(...)`: false when already signed
- Route: `app.temperature-deviations.show` at `/next/temperature-deviations/{deviation}`

- [ ] **Step 1: Write the failing tests**

```php
it('hides a deviation from another location', fn () => /* assertNotFound */ null);
it('shows the five sections', function () {
    // assertSeeInOrder: 'Date & Time', 'Reviewed & Acknowledged', 'Location & Storage Temperature Standards',
    // 'Temperature Deviation & Reason', 'Length of Temperature Deviation & Risk Analysis'
});
it('signs as review with initial and Jakarta date', function () {
    expect($d->refresh()->reviewed_by)->toBe('SCM 24 DEC 2026'); // travel to 2026-12-23 20:00 UTC
});
it('keeps the first signature on a second press', function () {});
it('refuses signing by Super Admin or before the analysis', function () { /* assertForbidden; no change */ });
it('links sheet readings to the new view page', function () {});
```

- [ ] **Step 2: Run, expect FAIL**
- [ ] **Step 3: Implement** per `ViewTemperatureDeviation` and the resource infolist. Signing needs `is_acknowledged == false` and `isReadyToSign`. Toasts "Marked as reviewed successfully by Supply Chain Manager." / "Marked as acknowledged successfully by QA Manager.". Edit button (Supply Chain Officer, QA Staff, QA Supervisor) appears in Task 2.
- [ ] **Step 4: Run, expect PASS**
- [ ] **Step 5: Commit** `feat(ui): add temperature deviation view and sign-off`

### Task 2: Create and edit form

**Files:**
- Create: `TemperatureDeviations/Form.php` + view
- Modify: `routes/web.php`, deviation `show` view, humidity `Form::nextPage`, `SheetFormTest.php`
- Test: `tests/Feature/Ui/DeviationFormTest.php`

**Interfaces:**
- Consumes: `DeviationAccess`, `DeviationSignoff`, `SheetAccess::locationIds`, `SheetAccess::query`.
- Routes: `app.temperature-deviations.create`, `.edit` (`/{deviation}/edit`). Declare `create` before `show`.
- Create query string (as Filament): `temp_id, location_id, room_id, room_temperature_id, serial_number_id, time (H:i), temperature_deviation`.

- [ ] **Step 1: Write the failing tests**

```php
it('prefills from the query string and links that sheet', function () {});
it('ignores a temp_id and location outside scope', function () {});
it('creates by hand with no sheet today', function () {
    expect($d->temperature_humidity_id)->toBeNull()->and($d->pic)->toBe('SEC 23 DEC 2026');
});
it('links the newest sheet of the same room otherwise', function () {});
it('requires deviation and reason from Security, length and risk from QA', function () {});
it('lets only Supply Chain Officer or Security write the deviation and reason', function () {});
it('lets only QA Staff or Supervisor write length and risk', function () {});
it('keeps the SCM signature when QA edits, and the QA one when SCM edits', function () {});
it('saves 0 and negative deviations', function () {});
it('rejects a room, serial or standard from elsewhere', function () {});
it('signs from the edit page by role, ready or not', function () {});
it('sends an out-of-range sheet reading here with a success toast', function () {});
```

- [ ] **Step 2: Run, expect FAIL**
- [ ] **Step 3: Implement.** Sections in resource order with its labels; Room, Serial Number and Standards depend on their parent and clear when it changes. A section the role may not write is disabled and its values are never saved; a prefilled `temperature_deviation` is still saved on create for any role. Apply "Changes" 1, 3, 4, 5. Toasts "Temperature Deviation successfully created" / "updated"; redirect to the All list (Filament route until Task 3, then `app.temperature-deviations.index`).
- [ ] **Step 4: Run, expect PASS**
- [ ] **Step 5: Commit** `feat(ui): add temperature deviation form`

### Task 3: All list

**Files:**
- Create: `TemperatureDeviations/Index.php` + view
- Modify: `routes/web.php`, `Navigation.php`, dashboard view (cards), `Form` redirect
- Test: `tests/Feature/Ui/DeviationListTest.php`

**Interfaces:**
- Consumes: `DeviationAccess`, `WithTable`, shared components.
- Route: `app.temperature-deviations.index`, title "All Temperature Deviations".

- [ ] **Step 1: Write the failing tests**

```php
it('shows only the user\'s location, newest first', function () {});
it('searches date, time, location and room', function () {});
it('sorts by date, location and time', function () {});
it('filters by location, room and period month', function () {});
it('offers New only to Supply Chain Officer and Security', function () {});
it('limits row edit and delete to Supply Chain Officer and QA Staff or Supervisor', function () {});
it('bulk deletes only deviations inside scope', function () {});
```

- [ ] **Step 2: Run, expect FAIL**
- [ ] **Step 3: Implement.** The eleven columns of the resource table; default order `created_at` desc; Location filter limited to BP1/BP2, Room filter independent of it, Period filters `date`. Toasts "Temperature Deviation deleted successfully", "Selected Temperature Deviation(s) deleted successfully".
- [ ] **Step 4: Run, expect PASS**
- [ ] **Step 5: Commit** `feat(ui): add temperature deviation list`

### Task 4: Pending Review and Pending Acknowledgement

**Files:**
- Create: `TemperatureDeviations/Pending.php` + view
- Modify: `routes/web.php`, `Navigation.php`, dashboard view
- Test: `tests/Feature/Ui/DeviationPendingTest.php`

**Interfaces:**
- Consumes: `DeviationAccess`, `DeviationSignoff`.
- Produces: `Pending` with `public string $mode` (`reviewed|acknowledged`), set by routes `app.temperature-deviations.reviewed` / `.acknowledged`.

- [ ] **Step 1: Write the failing tests**

```php
it('lists only unsigned deviations with length and risk analysis', function () {});
it('signs one and drops it from the list', function () {});
it('tells the second signer it is already signed', function () {});
it('bulk signs only pending rows inside scope and keeps earlier signatures', function () {});
it('refuses signing by other roles', function () {});
```

- [ ] **Step 2: Run, expect FAIL**
- [ ] **Step 3: Implement.** Nine columns of the pending pages; search and sort on date and time; default date desc; no filters. Titles, empty texts and toasts from the two Filament pages. Pages open for any signed-in user; only signing is role-limited.
- [ ] **Step 4: Run, expect PASS**
- [ ] **Step 5: Commit** `feat(ui): add pending deviation review and acknowledgement lists`

### Task 5: Excel and PDF export

**Files:**
- Create: `TemperatureDeviations/Export.php` + view, `Concerns/ChoosesMonth.php`
- Modify: humidity `Export.php` (use the trait), All list view (dialog and `<livewire:pdf-export-status />`)
- Test: `tests/Feature/Ui/DeviationExportTest.php`

**Interfaces:**
- Consumes: `TemperatureDeviationExport($records)`, `ExportTemperaturePdf::dispatch($token, TemperaturePdfExport::DEVIATION, $ids, $userId)`, `PdfExportStatus`.
- Produces: `Export::exportExcel()`, `exportPdf()`.

- [ ] **Step 1: Write the failing tests** (`Excel::fake()`, `Queue::fake()`)

```php
it('names the Excel file with the room when one is chosen', function () {
    Excel::assertDownloaded('TemperatureDeviation_BIZPARK_1_COLD_STORAGE_DEC2026.xlsx');
});
it('exports all rooms to Excel when none is chosen', function () {});
it('requires a room for PDF', function () {});
it('refuses another location for a location-bound user', function () {});
it('reports "No data is found"', function () {});
it('queues the chosen deviations and caps at 1000', function () {});
```

- [ ] **Step 2: Run, expect FAIL**
- [ ] **Step 3: Implement** per `ListTemperatureDeviations`: fields, month choice, messages. Rooms optional for XLSX, required for PDF; no "Export All Locations".
- [ ] **Step 4: Run, expect PASS**, then `npm run build` and the full suite.
- [ ] **Step 5: Manual check** at 390px and 1440px, light and dark, against the testing database, including a sheet reading that opens the deviation form.
- [ ] **Step 6: Commit** `feat(ui): add temperature deviation exports`
