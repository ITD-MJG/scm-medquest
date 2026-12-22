# Remove Filament, Part 1: Foundation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** New login, password change, profile, sidebar layout and dashboard in Livewire + Basecoat, running beside Filament.

**Architecture:** New screens live under `/next` with route names `app.*`, sharing the `web` guard, models and database with Filament. Visual code is copied from `/home/rizkydhani/www/projects/mjg-scm-incoming` (called `INCOMING` below). Part 6 moves the prefix to `/dashboard`.

**Tech Stack:** Laravel 13, Livewire 4.4, Tailwind CSS 4, `basecoat-css` ^1.4.9 (nova), Pest 4, Vite 6 (keep the current Vite version).

**Spec:** `docs/superpowers/specs/2026-12-22-mjg-scm-remove-filament-design.md`

## Roadmap

Each part gets its own plan, written when the previous one is done.

1. Foundation (this plan)
2. Temperature & Humidity, Room Temperatures, PDF export status/preview
3. Temperature Deviation
4. Master data
5. Admin settings
6. Cutover: prefix to `/dashboard`, remove Filament and receipt screens

## Global Constraints

- Work on branch `feat/remove-filament` in a worktree under `.worktrees/`.
- No schema changes. Do not edit Filament screens.
- Current Filament behaviour is the parity specification.
- No CDN assets at runtime.
- Sign-in is limited to active users with an `@medquest.co.id` email.
- Times use `Asia/Jakarta` wherever current code does.
- Tests run on `medquest_scm_testing` (`.env.testing`): `php artisan test --compact`.
- Before Task 1, run the full suite once and record existing failures.

## Review Focus

- Profile email changed to another domain: rejected, so the user cannot lock themselves out (Task 4).
- User deactivated mid-session: logged out on the next request (Task 2).
- User without `location_id` and without an all-locations role: zero counts, no records (Task 5).
- User who must change password opens any other page, including profile: redirected (Task 2). Stricter than Filament, which allows profile.
- Repeated wrong passwords: throttled (Task 1).

---

### Task 1: Assets and login

**Files:**
- Modify: `composer.json`, `package.json`, `resources/css/app.css`, `resources/js/app.js`, `bootstrap/app.php`, `routes/web.php`, `tests/Pest.php`
- Create: `app/Enums/LoginResult.php`, `app/Services/AccountAuthenticator.php`, `app/Livewire/Auth/Login.php`, `resources/views/livewire/auth/login.blade.php`, `resources/views/components/{brand-logo,icon,toast}.blade.php`, `resources/views/components/layouts/guest.blade.php`, `public/images/{medquest-logo,medquest-favicon}.png`
- Test: `tests/Feature/Ui/LoginTest.php`

**Interfaces:**
- Produces: route `app.login` (`/next/login`); `AccountAuthenticator::attempt(string $login, string $password, bool $remember = false): LoginResult`; `AccountAuthenticator::isAllowedEmail(?string $email): bool`; Pest helper `uiUser(?string $role = null, array $attributes = []): User` (factory user, `Role::findOrCreate`); components `<x-icon name>`, `<x-brand-logo>`, `components.layouts.guest`.

- [ ] **Step 1: Dependencies and assets.** `composer require livewire/livewire:^4.4` (direct dependency so it survives Filament removal). `npm install basecoat-css@^1.4.9 && npm uninstall daisyui`. Copy `app.css`, `app.js`, the three components, guest layout and both images from `INCOMING`; keep `import './bootstrap'` in `app.js`. Drop JS specific to receipts.
- [ ] **Step 2: Write failing tests**

```php
it('signs in by email, username and initial', function (string $field) {
    $user = uiUser(attributes: ['username' => 'budi', 'initial' => 'BD']);
    Livewire::test(Login::class)->set('login', $user->{$field})->set('password', 'password')
        ->call('authenticate')->assertRedirect(route('app.dashboard'));
    $this->assertAuthenticatedAs($user);
})->with(['email', 'username', 'initial']);

it('rejects', function (array $attributes, string $password, string $message) {
    uiUser(attributes: ['username' => 'budi', ...$attributes]);
    Livewire::test(Login::class)->set('login', 'budi')->set('password', $password)
        ->call('authenticate')->assertSee($message);
    $this->assertGuest();
})->with([
    'wrong password' => [[], 'nope', 'These credentials do not match our records.'],
    'inactive' => [['is_active' => false], 'password', 'Your account is deactivated. Please contact administrator.'],
    'other domain' => [['email' => 'budi@example.com'], 'password', 'Only Medquest email addresses (@medquest.co.id) are allowed to sign in.'],
]);
```

Also `it('throttles after 5 failed attempts')`: the 6th call with the correct password shows `Too many login attempts` and stays guest. `it('sends a forced-change user to the password page')`: `assertRedirect(url('/next/first-time-password-change'))`.

- [ ] **Step 3:** Run `php artisan test --compact tests/Feature/Ui/LoginTest.php`. Expected: FAIL.
- [ ] **Step 4: Implement.** Port `LoginResult`, `AccountAuthenticator`, `Login` and its view from `INCOMING`, using `app.*` route names. Brand panel heading `Temperature Monitoring`, text `Sign in to manage temperature and humidity records, deviations, and sign-offs.`; label stays `Email / Username / Initial`. Routes: `Route::prefix('next')->name('app.')`. Add a placeholder `app.dashboard` route. In `bootstrap/app.php`: `redirectGuestsTo(fn () => route('app.login'))`, `redirectUsersTo(fn () => route('app.dashboard'))`; confirm Filament's own `/dashboard` guest redirect is unchanged.
- [ ] **Step 5:** Run the tests and `npm run build`. Expected: PASS, build succeeds.
- [ ] **Step 6: Commit** `feat(ui): add Basecoat login`

### Task 2: Account guards, forced password change, logout, 403

**Files:**
- Create: `app/Http/Middleware/{EnsureAccountActive,EnsurePasswordChanged}.php`, `app/Http/Controllers/Auth/{AppLogoutController,FirstTimePasswordChangeController}.php`, `resources/views/auth/first-time-password-change.blade.php`
- Modify: `bootstrap/app.php`, `routes/web.php`, `app/Http/Middleware/HandleForbiddenAccess.php`
- Test: `tests/Feature/Ui/AccountGuardTest.php`

**Interfaces:**
- Produces: middleware aliases `account.active`, `password.changed`; routes `app.logout` (POST), `app.password.first` (GET), `app.password.first.update` (POST). Protected app pages use `['auth', 'account.active', 'password.changed']`.

- [ ] **Step 1: Write failing tests**
  - `it('logs out a deactivated user')`: GET `app.dashboard` as inactive user redirects to `app.login` with session `error`; guest.
  - `it('forces a password change')`: flagged user GET `app.dashboard` redirects to `app.password.first`.
  - `it('clears the flag after a valid change')`: POST `password` + `password_confirmation` = `NewPass123!` redirects to `app.dashboard`; `password_change_required` false, `password_changed_at` not null.
  - `it('rejects a short or unconfirmed password')`: session errors on `password`; flag still true.
  - `it('logs out')`: POST `app.logout` leaves guest.
  - `it('turns a 403 into logout and login message')`: register a test-only web route doing `abort(403)`; GET it as a user; assert redirect to `app.login`, session `error` starts with `Access denied.`, guest.
- [ ] **Step 2:** Run the file. Expected: FAIL.
- [ ] **Step 3: Implement.** Port the two middleware and the password controller/view from `INCOMING`. Rules: `['required', 'confirmed', Password::default()]`; page title `Change Password Required`, button `Change Password & Continue`, name and email shown disabled. In `HandleForbiddenAccess`, replace both redirects to `logout.403` with: log out, invalidate session, regenerate token, redirect to `app.login` with `Access denied. You don't have permission to access that resource. Please log in again or contact your administrator.` (Today's redirect is a GET to a POST-only route, which then targets a route that does not exist. The new test pins the fix.)
- [ ] **Step 4:** Run the file and `tests/Feature/PasswordChangeRequiredTest.php`. Expected: PASS.
- [ ] **Step 5: Commit** `feat(ui): add account guards and password change`

### Task 3: App layout and sidebar

**Files:**
- Create: `app/Support/Navigation.php`, `resources/views/components/layouts/app.blade.php`, `resources/views/components/{app-sidebar,table-pagination,sort-header}.blade.php`
- Test: `tests/Feature/Ui/NavigationTest.php`

**Interfaces:**
- Produces: `Navigation::for(User $user): array` of `['label' => string, 'items' => [['label', 'icon', 'url', 'active' => bool]]]`, empty groups omitted; layout `components.layouts.app` with `title` and optional `breadcrumbs` (`[['label', 'url' => ?string]]`) props. Later parts swap item URLs here.

- [ ] **Step 1: Write failing tests** asserting group => item labels per role:

| Group | Items, in order | Visible to |
|---|---|---|
| Temperature & Humidity | All | everyone |
| | Pending Review, Pending Acknowledgement | Super Admin, Supply Chain Manager, QA Manager |
| Temperature Deviation | same three | same as above |
| Master Data | Products, Principals, Carriers, Locations, Rooms, Departments, Room Temperatures, Serial Numbers | Super Admin, Admin |
| Admin Settings | Users | Super Admin, Admin |
| | Roles, Permissions | Super Admin |
| | Approval Flows, SAP Connections | Super Admin, Admin |
| | Notification Settings | Super Admin |
| | Notification Logs | Super Admin, Admin |

Datasets: `Super Admin`, `Admin`, `QA Manager`, `QA Staff`.

- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3: Implement.** URLs are the existing `filament.dashboard.resources.*` routes. Port layout and sidebar from `INCOMING`, rendering from `Navigation`; groups start collapsed except the active one; user menu has name, Profile (`app.profile`) and Log out. Omit the notifications menu. Links to Filament pages must not use `wire:navigate`.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5: Commit** `feat(ui): add app layout and navigation`

### Task 4: Profile

**Files:**
- Create: `app/Http/Controllers/Auth/ProfileController.php`, `resources/views/auth/profile.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Ui/ProfileTest.php`

**Interfaces:**
- Produces: routes `app.profile` (GET), `app.profile.update` (PUT).

- [ ] **Step 1: Write failing tests**: name and email update; blank password keeps the hash; a confirmed new password changes it; duplicate email errors; `x@example.com` errors on `email`.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3: Implement.** Rules: `name` required max:255; `email` required, email, max:255, unique on `users` ignoring self, `ends_with:@medquest.co.id`; `password` nullable, confirmed, `Password::default()`. After a password change, keep the current session signed in on Filament pages too: Filament uses `AuthenticateSession`, so update the session's stored password hash. Title `Edit Profile`, subheading `Update your personal information and password.`, sections `Personal Information` and `Change Password` (help `Leave blank to keep current password.`), success `Profile updated successfully`.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5: Commit** `feat(ui): add profile page`

### Task 5: Dashboard

**Files:**
- Create: `app/Livewire/Dashboard.php`, `resources/views/livewire/dashboard.blade.php`, `database/factories/TemperatureHumidityFactory.php`
- Modify: `app/Models/TemperatureHumidity.php` (`HasFactory`, scope), `routes/web.php`
- Test: `tests/Feature/Ui/DashboardTest.php`

**Interfaces:**
- Produces: `TemperatureHumidity::scopeComplete(Builder $query): void` (all `time_`, `temp_`, `pic_` for 0200, 0500, 0800, 1100, 1400, 1700, 2000, 2300 not null); `TemperatureHumidityFactory` with state `complete()`; Livewire view data `$humidityStats`, `$deviationStats` as `['total' => int, 'review' => int, 'acknowledge' => int]`, and `$recentHumidities`, `$recentDeviations`.

- [ ] **Step 1: Write failing tests**
  - Counts: `total` = rows whose `date` month equals the current month (any year, as today's widget); `review` = `is_reviewed` false and complete; `acknowledge` = `is_acknowledged` false and complete. For deviations, complete = `length_temperature_deviation` and `risk_analysis` not null. Seed one row on each side of every condition.
  - Location scope: all locations for `Super Admin`, `Admin`, `Supply Chain Manager`, `QA Manager`, `QA Staff` (deviations also `QA Supervisor`; humidity does not, matching today). Others see their `location_id` only; no location sees zero counts and no records.
  - Recent lists: at most 8 each, ordered `date` desc then `id` desc.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3: Implement**, replacing the placeholder route. Follow `INCOMING`'s dashboard layout: greeting `Welcome back, {name} {emoji}` with its time-of-day emoji, one random line from a short list about careful temperature monitoring, two headed stat rows `Temperature & Humidity` and `Temperature Deviation` with cards `Total Data (this month)`, `Pending Review`, `Pending Acknowledged` linking to the Filament index/reviewed/acknowledged pages, then two recent tables. Columns: Date, Location, Room, Reviewed, Acknowledged; deviations add Time and Deviation. Rows link to the Filament view page.
- [ ] **Step 4:** Run `php artisan test --compact`. Expected: no failures beyond the recorded baseline.
- [ ] **Step 5: Manual check.** `npm run build`, then view `/next/login` and `/next/dashboard` at 390px and 1440px: no horizontal scroll, sidebar opens and closes, light and dark both readable. Confirm `/dashboard` (Filament) still works.
- [ ] **Step 6: Commit** `feat(ui): add dashboard`
