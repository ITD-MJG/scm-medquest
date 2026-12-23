# Remove Filament 5: Admin Settings Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Rebuild Departments, Roles, Permissions, Users, SAP Connections, Approval Flows, Notification Settings and Notification Logs as Livewire screens under `/next`.

**Architecture:** Each screen subclasses `App\Livewire\MasterData\ResourceIndex` / `ResourceForm` from Part 4, which gain per-screen roles, extra row and bulk actions, delete blocking and a few field types.

**Tech Stack:** Laravel, Livewire, Basecoat, Tailwind, Pest, spatie/laravel-permission.

**Spec:** `docs/superpowers/specs/2026-12-22-mjg-scm-remove-filament-design.md`

## Global Constraints

- No schema, role or Filament file changes. The resources in `app/Filament/Resources/{Departments,Roles,Permissions,Users,SapConnections,ApprovalFlows,NotificationSettings,NotificationLogs}` are the spec for labels, help texts, columns, default sort, filters, actions and messages.
- Access (403 in `boot()`): Departments, Users, Approval Flows, SAP Connections, Notification Logs: `Super Admin`, `Admin`. Roles, Permissions, Notification Settings: `Super Admin`.
- Tables follow the Temperature & Humidity list (as Part 4 does).
- Writes in `DB::transaction`; deletes per model; record ids from the client are looked up through the screen's `query()`.
- Routes `/next/{slug}` named `app.{slug}.{index,create,edit,show}`, inside the `password.changed` group; `Navigation` entry changes to `app.{slug}.index`.

## Review Focus

- A user outside the allowed roles calling any screen or action gets 403/redirect.
- The hidden system user (id 1) cannot be edited, deleted or changed through any action or bulk selection.
- Creating two users whose names share the first 8 characters works instead of failing on the unique username.
- A SAP password is never sent to the browser; saving with it blank keeps the stored one.
- Deleting something still in use (approval flow with instances) shows a message, not a server error.

## Shared interfaces (added in Task 1)

`ResourceIndex`: `protected array $roles`; `bool $creatable = true, $editable = true, $bulkDelete = true`; `protected function blockedReason(Model $record): ?string` (non-null: not deleted, warning toast); viewData keys `rowActions`, `bulkActions` (partial names, `$row` in scope); column `type: 'badges'` (value is a list) and optional `variant: Closure(Model): string`.

`ResourceForm`: `protected array $roles`; `?string $uuidColumn = null`; `protected function record(string $key): ?Model`; `protected function values(Model $record): array`; `protected function persist(array $data): Model`; `protected function sections(): array<key, {title, description}>`; field keys `section`, `help`, `hideOnEdit`; types `number`, `email`, `password`, `multiselect` (value list).

---

### Task 1: Shared extensions + Departments

**Files:** `app/Livewire/MasterData/Resource{Index,Form}.php`, `resources/views/livewire/master-data/{index,form}.blade.php`, `app/Livewire/Departments/{Index,Form}.php`, `tests/Feature/Ui/DepartmentTest.php`

- [ ] Failing tests: lists/searches/creates/edits; code max 3 and unique (own code passes); deletes row and selected; 403 for `QA Manager`.
- [ ] Implement, run `vendor/bin/pest tests/Feature/Ui`, commit `feat(ui): rebuild departments`.

### Task 2: Roles and Permissions (`Super Admin` only)

**Files:** `app/Livewire/{Roles,Permissions}/{Index,Form}.php`, `tests/Feature/Ui/RolePermissionTest.php`

- Role: `Role Name` required max 255, unique per guard. The `Super Admin` role cannot be renamed or deleted.
- Permission: `Permission Name` required max 255 unique; columns name, created_at (sortable); default sort name; no bulk delete.
- [ ] Failing tests: create/edit/delete each; duplicate name is a field error; `Admin` gets 403; `Super Admin` role protected.
- [ ] Implement, test, commit `feat(ui): rebuild roles and permissions`.

### Task 3: Users

**Files:** `app/Livewire/Users/{Index,Form}.php`, `views/livewire/users/_{filters,row-actions,bulk-actions}.blade.php`, `tests/Feature/Ui/UserManagementTest.php`

- `Index`: `resetPassword(int)`, `generateUsername(int)`, `forcePasswordChange(int)`, `toggleActive(int)`, `activateSelected()`, `deactivateSelected()`, `forcePasswordChangeSelected()`, `generateUsernameSelected()`, `assignLocationSelected(int $locationId)` (1 or 2). Query excludes id 1, newest first. Filters Roles (role id 1 excluded), User Status, First Time Password Change.
- `generateUsername` on others: visible when empty, or actor is Super Admin (enforced server side). Nobody deletes or deactivates their own account.
- `Form`: create sets `userId`, `username` (first 8 of dotted lowercase name, numbered on collision), password `Scm2025!`; role synced from one select.
- [ ] Failing tests: create defaults; colliding usernames; each row action; bulk actions skip id 1; filters; `QA Staff` 403; edit of id 1 is 404.
- [ ] Implement, test, commit `feat(ui): rebuild users`.

### Task 4: SAP Connections

**Files:** `app/Livewire/SapConnections/{Index,Form,Show}.php`, `views/livewire/sap-connections/{show,_row-actions}.blade.php`, `tests/Feature/Ui/SapConnectionTest.php`

- Driver change sets port `mysql` 3306, `sqlsrv` 1433, `hana` 30015. Password written only when filled, never loaded.
- `test(int $id)` on Index, `test()` on Show, via `SapConnectionTester`.
- [ ] Failing tests: creates; blank password on edit keeps it and it is absent from the HTML; duplicate name; test success and failure toasts (mocked tester); view masks password.
- [ ] Implement, test, commit `feat(ui): rebuild SAP connections`.

### Task 5: Approval Flows with steps

**Files:** `app/Livewire/ApprovalFlows/{Index,Form,Steps}.php`, `views/livewire/approval-flows/{steps,_steps}.blade.php`, `tests/Feature/Ui/ApprovalFlowTest.php`

- One flow per `model_type`; saving an active flow calls `activate()`. A flow with instances is not deleted.
- `Steps` mirrors `Rooms\Temperatures`: ids only through `$flow->steps()`; sequence min 1, default max+1, unique in the flow; role select of role names.
- [ ] Failing tests: create/activate; duplicate document type; delete blocked with instances; add/edit/delete step; duplicate sequence is a field error; another flow's step is 404.
- [ ] Implement, test, commit `feat(ui): rebuild approval flows`.

### Task 6: Notification Settings (`Super Admin` only)

**Files:** `app/Livewire/NotificationSettings/{Index,Form}.php`, `views/livewire/notification-settings/_columns.blade.php`, `tests/Feature/Ui/NotificationSettingTest.php`

- `event_key` unique, fixed on edit; roles and users multiselect synced to the pivots. `Last Updated` hidden until ticked in Column.
- [ ] Failing tests: create with roles and users; edit keeps key and resyncs; bulk delete; row has no delete; `Admin` 403.
- [ ] Implement, test, commit `feat(ui): rebuild notification settings`.

### Task 7: Notification Logs (read only)

**Files:** `app/Livewire/NotificationLogs/{Index,Show}.php`, `views/livewire/notification-logs/{_filters,show}.blade.php`, `tests/Feature/Ui/NotificationLogTest.php`

- No create, edit or delete. Filters Notification Type, Status, Success Status.
- [ ] Failing tests: lists newest first and filters; view shows error and JSON payload; delete calls are 404.
- [ ] Implement, test, commit `feat(ui): rebuild notification logs`.

## After the tasks

Browser check at 1440 and 390 px, full suite, one fresh reviewer with the Review Focus above.

## What follows

Part 6: move the new screens to `/dashboard`, remove Filament and the incoming receipt screens.
