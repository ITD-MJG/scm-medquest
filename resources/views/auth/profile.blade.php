<x-layouts.app title="Edit Profile">
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Edit Profile</h1>
            <p class="text-sm text-muted-foreground">Update your personal information and password.</p>
        </div>

        @if (session('status'))
            <div class="alert" role="status">
                <x-ui-icon name="check" />
                <p>{{ session('status') }}</p>
            </div>
        @endif

        <form method="POST" action="{{ route('app.profile.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            @foreach ([
                ['Personal Information', null, [
                    ['name', 'Name', 'text', 'name', old('name', $user->name), null],
                    ['email', 'Email', 'email', 'email', old('email', $user->email), null],
                ]],
                ['Change Password', 'Enter a new password if you want to change it.', [
                    ['password', 'New password', 'password', 'new-password', '', 'Leave blank to keep current password.'],
                    ['password_confirmation', 'Confirm new password', 'password', 'new-password', '', null],
                ]],
            ] as [$heading, $description, $fields])
                <section class="space-y-4 rounded-xl border border-border bg-card p-5 text-card-foreground">
                    <div>
                        <h2 class="font-semibold">{{ $heading }}</h2>
                        @if ($description)
                            <p class="text-sm text-muted-foreground">{{ $description }}</p>
                        @endif
                    </div>

                    @foreach ($fields as [$field, $label, $type, $autocomplete, $value, $help])
                        <div class="field" data-invalid="{{ $errors->has($field) ? 'true' : 'false' }}">
                            <label for="{{ $field }}">{{ $label }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" class="input" autocomplete="{{ $autocomplete }}" value="{{ $value }}" @required($type !== 'password') aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}">
                            @if ($help)
                                <p class="text-xs text-muted-foreground">{{ $help }}</p>
                            @endif
                            @error($field)
                                <p class="text-sm text-destructive" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </section>
            @endforeach

            <button type="submit" class="btn" data-variant="primary">Save changes</button>
        </form>
    </div>
</x-layouts.app>
