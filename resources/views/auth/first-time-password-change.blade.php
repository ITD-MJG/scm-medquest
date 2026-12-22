<x-layouts.guest title="Change Password">
    <main class="flex min-h-dvh items-center justify-center bg-muted/40 p-6">
        <section class="w-full max-w-md rounded-xl border border-border bg-card p-6 text-card-foreground shadow-sm sm:p-8">
            <div class="mb-6 flex items-center gap-3">
                <div class="inline-flex items-center rounded-lg border border-border bg-card px-3 py-2">
                    <x-brand-logo class="h-6 w-auto" />
                </div>
            </div>

            <div class="space-y-2">
                <h1 class="text-xl font-semibold tracking-tight">Change Password Required</h1>
                <p class="text-sm text-muted-foreground">
                    @if (session('password_change_required'))
                        {{ session('password_change_required') }}
                    @else
                        For security reasons, you must change your password before continuing to use the system.
                    @endif
                </p>
            </div>

            <dl class="mt-5 grid gap-1 rounded-lg border border-border bg-muted/50 p-4 text-sm">
                <div class="flex flex-wrap justify-between gap-2">
                    <dt class="text-muted-foreground">Name</dt>
                    <dd class="font-medium">{{ $user->name }}</dd>
                </div>
                <div class="flex flex-wrap justify-between gap-2">
                    <dt class="text-muted-foreground">Email</dt>
                    <dd class="font-medium">{{ $user->email }}</dd>
                </div>
            </dl>

            <form method="POST" action="{{ route('app.password.first.update') }}" class="mt-6 grid gap-5">
                @csrf

                <div class="field" data-invalid="{{ $errors->has('password') ? 'true' : 'false' }}">
                    <label for="password">New Password</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="new-password"
                        autofocus
                        required
                        aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                        @error('password') aria-describedby="password-error" @enderror
                    >
                    <p class="text-xs text-muted-foreground">Use at least 8 characters.</p>
                    @error('password')
                        <p id="password-error" class="text-sm text-destructive" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="password_confirmation">Confirm New Password</label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <button type="submit" class="btn w-full" data-variant="primary" data-size="lg">
                    Change Password &amp; Continue
                </button>
            </form>

            <form method="POST" action="{{ route('app.logout') }}" class="mt-4">
                @csrf
                <button type="submit" class="btn w-full" data-variant="ghost">
                    <x-ui-icon name="log-out" />
                    <span>Log out</span>
                </button>
            </form>
        </section>
    </main>
</x-layouts.guest>
