<div class="grid min-h-dvh lg:grid-cols-2">
    <section
        data-testid="login-brand-panel"
        class="relative flex flex-col justify-between gap-3 overflow-hidden bg-[#101399] px-5 pb-5 pt-5 text-white sm:gap-8 sm:px-10 sm:pb-10 sm:pt-8 lg:min-h-dvh lg:gap-0 lg:p-14"
    >
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 text-white/15">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" class="absolute -right-6 top-4 size-28 rotate-6 sm:size-40 lg:-right-10 lg:top-16 lg:size-72"><path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/><path d="M12 22V12"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="m7.5 4.27 9 5.15"/></svg>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" class="absolute -left-4 bottom-2 size-24 -rotate-6 sm:size-36 lg:-left-8 lg:bottom-28 lg:size-80"><path d="M22 8.35V20a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8.35A2 2 0 0 1 3.26 6.5l8-3.2a2 2 0 0 1 1.48 0l8 3.2A2 2 0 0 1 22 8.35Z"/><path d="M6 18h12"/><path d="M6 14h12"/><rect width="12" height="12" x="6" y="10"/></svg>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" class="absolute bottom-3 right-6 size-20 sm:size-32 lg:bottom-10 lg:right-12 lg:size-56"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg>
        <svg viewBox="0 0 400 200" fill="none" stroke="currentColor" stroke-width="1" stroke-dasharray="4 6" stroke-linecap="round" class="absolute inset-x-0 top-1/2 hidden w-full opacity-60 sm:block"><path d="M-10 160C80 40 160 200 240 100S360 20 410 60"/><circle cx="240" cy="100" r="4" fill="currentColor"/><circle cx="60" cy="108" r="4" fill="currentColor"/></svg>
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
