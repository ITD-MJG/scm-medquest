<div class="grid min-h-dvh lg:grid-cols-2">
    <section
        data-testid="login-brand-panel"
        class="relative flex flex-col justify-between gap-3 overflow-hidden bg-[#101399] px-5 pb-5 pt-5 text-white sm:gap-8 sm:px-10 sm:pb-10 sm:pt-8 lg:min-h-dvh lg:gap-0 lg:p-14"
    >
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 text-white/15">
        {{-- Phones: one row between the top edge and the heading, so nothing overlaps or clips. --}}
        <div class="absolute bottom-14 right-4 top-3 flex items-center gap-2 min-[390px]:gap-3 sm:contents">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" class="aspect-square h-full max-h-11 min-[390px]:max-h-16 rotate-6 sm:absolute sm:right-1 sm:top-4 sm:size-40 sm:max-h-none lg:right-4 lg:top-16 lg:size-72"><path d="M14 4v10.54a4 4 0 1 1-4 0V4a2 2 0 0 1 4 0Z"/><path d="M12 9v7"/><circle cx="12" cy="18" r="1.5"/><path d="M17 5h3"/><path d="M17 8h2"/><path d="M17 11h3"/></svg>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" class="aspect-square h-full max-h-11 min-[390px]:max-h-16 -rotate-6 sm:absolute sm:-left-4 sm:bottom-2 sm:size-36 sm:max-h-none lg:-left-8 lg:bottom-12 lg:size-64"><path d="M7 16.3c2.2 0 4-1.83 4-4.05 0-1.16-.57-2.26-1.71-3.19S7.29 6.75 7 5.3c-.29 1.45-1.14 2.84-2.29 3.76S3 11.1 3 12.25c0 2.22 1.8 4.05 4 4.05z"/><path d="M12.56 6.6A10.97 10.97 0 0 0 14 3.02c.5 2.5 2 4.9 4 6.5s3 3.5 3 5.5a6.98 6.98 0 0 1-11.91 4.97"/></svg>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" class="aspect-square h-full max-h-11 min-[390px]:max-h-16 sm:absolute sm:bottom-3 sm:right-6 sm:size-32 sm:max-h-none lg:bottom-10 lg:right-12 lg:size-56"><path d="M2 12h20"/><path d="M12 2v20"/><path d="m20 16-4-4 4-4"/><path d="m4 8 4 4-4 4"/><path d="m16 4-4 4-4-4"/><path d="m8 20 4-4 4 4"/></svg>
        </div>
        <svg viewBox="0 0 400 200" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" class="absolute inset-x-0 top-1/2 hidden w-full opacity-60 sm:block"><path d="M-10 50H410M-10 150H410" stroke-dasharray="4 6"/><path d="M-10 118 40 104 90 122 140 92 190 108 240 30 290 96 340 112 410 84"/><g fill="currentColor"><circle cx="40" cy="104" r="3"/><circle cx="90" cy="122" r="3"/><circle cx="140" cy="92" r="3"/><circle cx="190" cy="108" r="3"/><circle cx="240" cy="30" r="5"/><circle cx="290" cy="96" r="3"/><circle cx="340" cy="112" r="3"/></g></svg>
        </div>

        <x-brand-logo class="relative h-7 w-auto self-start sm:h-10" />

        <div class="relative max-w-md space-y-0 sm:space-y-3 lg:space-y-4">
            <p class="hidden text-sm font-medium uppercase tracking-[0.2em] text-white/75 sm:block">
                Medquest
            </p>
            <h1 class="text-xl font-semibold sm:text-3xl tracking-tight sm:text-4xl lg:text-5xl">
                Temperature Monitoring
            </h1>
            <p class="hidden text-sm leading-relaxed text-white/80 sm:block sm:text-base">
                Sign in to manage temperature and humidity records, deviations, and sign-offs.
            </p>
        </div>

        <p class="relative hidden text-xs text-white/70 lg:block">
            {{ config('app.name', 'Medquest SCM') }}
        </p>
    </section>

    <section
        data-testid="login-form-panel"
        class="flex items-start justify-center bg-white px-5 py-5 text-black sm:p-10 lg:min-h-dvh lg:items-center"
    >
        <div class="w-full max-w-md">
            <div class="mb-4 space-y-1 sm:mb-6 sm:space-y-2 lg:mb-8">
                <h2 class="text-2xl font-semibold sm:text-4xl tracking-tight text-black">Sign in</h2>
                <p class="text-sm text-muted-foreground sm:text-base">
                    Use your Medquest email, username, or initials.
                </p>
            </div>

            @if (session('status'))
                <div class="alert mb-5" role="status">
                    <x-ui-icon name="check" />
                    <p>{{ session('status') }}</p>
                </div>
            @endif

            @if (session('error'))
                <div class="alert mb-5" data-variant="destructive" role="alert">
                    <x-ui-icon name="circle-alert" />
                    <p>{{ session('error') }}</p>
                </div>
            @endif

            <form wire:submit="authenticate" class="grid gap-4 text-sm sm:gap-6 sm:text-base [&_.btn]:text-sm sm:[&_.btn]:text-base [&_input:not([type=checkbox])]:h-10 sm:[&_input:not([type=checkbox])]:h-12 [&_input:not([type=checkbox])]:text-sm sm:[&_input:not([type=checkbox])]:text-base [&_label]:text-sm sm:[&_label]:text-base" novalidate>
                <div class="field" data-invalid="{{ $errors->has('login') ? 'true' : 'false' }}">
                    <label for="login" class="font-medium text-black">Email / Username / Initial</label>
                    <input
                        id="login"
                        name="login"
                        type="text"
                        wire:model="login"
                        autocomplete="username"
                        autocapitalize="none"
                        spellcheck="false"
                        autofocus
                        required
                        aria-invalid="{{ $errors->has('login') ? 'true' : 'false' }}"
                        @error('login') aria-describedby="login-error" @enderror
                    >
                    @error('login')
                        <p id="login-error" class="text-sm text-destructive" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field" data-invalid="{{ $errors->has('password') ? 'true' : 'false' }}">
                    <label for="password" class="font-medium text-black">Password</label>
                    <div
                        class="relative"
                        x-data="{ visible: false }"
                    >
                        <input
                            id="password"
                            name="password"
                            class="input pe-10"
                            type="password"
                            x-bind:type="visible ? 'text' : 'password'"
                            wire:model="password"
                            autocomplete="current-password"
                            required
                            aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                            @error('password') aria-describedby="password-error" @enderror
                        >
                        <button
                            type="button"
                            class="btn absolute end-1.5 top-1/2 -translate-y-1/2 text-black hover:text-black"
                            data-variant="ghost"
                            data-size="icon-sm"
                            x-on:click="visible = !visible"
                            x-bind:aria-label="visible ? 'Hide password' : 'Show password'"
                            x-bind:aria-pressed="visible.toString()"
                        >
                            <x-ui-icon name="eye" x-show="! visible" />
                            <x-ui-icon name="eye-off" x-show="visible" />
                        </button>
                    </div>
                    @error('password')
                        <p id="password-error" class="text-sm text-destructive" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field" data-orientation="horizontal">
                    <input
                        id="remember"
                        name="remember"
                        type="checkbox"
                        wire:model="remember"
                    >
                    <label for="remember" class="text-black">Remember me on this device</label>
                </div>

                <button
                    type="submit"
                    class="btn mt-1 h-auto min-h-10 w-full !px-8 !py-3 sm:mt-2 sm:min-h-12 sm:!py-4 font-semibold !bg-[#101399] !text-white hover:!bg-[#0D0F7A] focus-visible:!ring-[#101399]/40"
                    data-variant="primary"
                    data-size="lg"
                    wire:loading.attr="disabled"
                    wire:target="authenticate"
                >
                    <span wire:loading.remove wire:target="authenticate">Sign in</span>
                    <span wire:loading wire:target="authenticate">Signing in…</span>
                </button>
            </form>

            <p class="mt-4 text-center sm:mt-6 text-xs text-muted-foreground">
                Access is limited to Medquest accounts. Contact your administrator if you cannot sign in.
            </p>
        </div>
    </section>
</div>
