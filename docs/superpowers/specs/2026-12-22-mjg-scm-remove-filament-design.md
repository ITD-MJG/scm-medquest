# Replace Filament with Livewire + Basecoat

**Date:** 2026-12-22
**Status:** Design approved; plan pending.

## Intent

Move `mjg-scm` off Filament so it looks and behaves like `mjg-scm-incoming`: one Medquest-branded system across both apps. (Intent is our reading; not corrected by the owner.)

## Goals

- No Filament packages, providers, classes or assets remain.
- Login, sidebar, app layout and dashboard follow `mjg-scm-incoming`.
- List pages keep the current Filament columns, search, sorting, filters, default sort, row and bulk actions, tabs, pagination and role-based visibility.
- Forms keep the same sections, field order, labels, defaults, validation, conditional show/hide/disable rules and permissions.
- Temperature & Humidity and Temperature Deviation keep their All, Pending Review and Pending Acknowledgement views and sign-off behaviour.

## Non-goals

- Changes to printed PDFs, Excel exports, notification emails, roles, location-based access or database schema.
- Data migration.
- New features or workflow changes.
- Changes to `mjg-scm-incoming`.

## Approved decisions

- Same repository, separate branch, same database.
- Stack copied from `mjg-scm-incoming`: Livewire 4, Tailwind 4, `basecoat-css` (nova style), its brand palette and assets.
- New screens are built alongside Filament; Filament is removed only after parity.
- Incoming receipt screens (both variants), their print routes, exports, imports and tests are removed. Tables and data stay. `mjg-scm-incoming` is the system for receipts.
- Dashboard: greeting, current Temperature & Humidity and Deviation counts, recent records for each.

## Approaches

| Approach | Trade-off |
|---|---|
| **In place, on a branch (chosen)** | Reuses models, services, database; no data move. Filament and new UI coexist during the work. |
| New separate app | Clean start, but `mjg-scm` would be left with nothing of its own and data must move again. |

## Screens in scope

1. Login, first-time password change, profile, dashboard, 403 handling.
2. Temperature & Humidity; Room Temperatures.
3. Temperature Deviation.
4. Master data: Locations (and view), Rooms (view, room-temperature relation), Carriers, Principals, Products (SAP pull, bulk actions), Serial Numbers.
5. Admin: Users, Roles, Permissions, Departments, Approval Flows (steps relation), Notification Settings, Notification Logs, SAP Connections.
6. PDF export status, PDF preview, queued PDF export.
7. Filament removal.

Order of work follows this list.

## Constraints

- Current behaviour is whatever the Filament code does; it is the specification for parity.
- Filament-provided behaviour must be replaced explicitly: panel auth and `canAccessPanel`, resource authorization, database transactions around writes, forced password change, active-user check, toasts, modals, confirmation dialogs.
- Times and signing keep the current timezone behaviour.
- URLs stay under `/dashboard/...` so bookmarks and email links keep working.

## Left to the builder

Component structure, shared table/form building blocks, test layout.
