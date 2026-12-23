<x-layouts.app title="Edit Profile">
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Edit Profile</h1>
            <p class="text-sm text-muted-foreground">Update your personal information and password.</p>
        </div>

        <form method="POST" action="{{ route('app.profile.update') }}" enctype="multipart/form-data" class="space-y-6">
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

            <section class="space-y-4 rounded-xl border border-border bg-card p-5 text-card-foreground" data-signature>
                <div>
                    <h2 class="font-semibold">Signature</h2>
                    <p class="text-sm text-muted-foreground">Draw or upload your signature. It will be used on exported documents.</p>
                </div>

                @if ($user->signature)
                    <div class="space-y-2">
                        <p class="text-sm font-medium">Current signature</p>
                        <button type="button" class="block max-w-full cursor-zoom-in rounded-md" aria-label="Preview saved signature" data-signature-open>
                            <img src="{{ route('app.profile.signature', ['v' => basename($user->signature, '.png')]) }}" alt="Your saved signature"
                                class="max-h-32 max-w-full rounded-md border border-border bg-white p-2">
                        </button>
                        <button type="submit" form="remove-signature" class="btn" data-variant="outline" data-size="sm">
                            <x-ui-icon name="trash" /> Remove signature
                        </button>
                    </div>
                @endif

                <div class="tabs w-full">
                    <nav role="tablist" aria-label="Signature source">
                        <button type="button" role="tab" id="signature-draw-tab" aria-controls="signature-draw" aria-selected="{{ $errors->has('signature_file') ? 'false' : 'true' }}">Draw</button>
                        <button type="button" role="tab" id="signature-upload-tab" aria-controls="signature-upload" aria-selected="{{ $errors->has('signature_file') ? 'true' : 'false' }}">Upload</button>
                    </nav>

                    <div role="tabpanel" id="signature-draw" aria-labelledby="signature-draw-tab" class="space-y-2">
                        <canvas data-signature-canvas width="600" height="200" role="img" aria-label="Signature drawing area"
                            class="aspect-[3/1] w-full touch-none cursor-crosshair rounded-md border border-dashed border-border bg-white"></canvas>
                        <input type="hidden" name="signature_data" value="{{ old('signature_data') }}">
                        <button type="button" class="btn" data-variant="ghost" data-size="sm" data-signature-clear>Clear</button>
                        @error('signature_data')
                            <p class="text-sm text-destructive" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div role="tabpanel" id="signature-upload" aria-labelledby="signature-upload-tab" class="field" hidden>
                        <label data-signature-dropzone
                            class="flex aspect-[3/1] min-h-32 w-full cursor-pointer flex-col items-center justify-center gap-1 rounded-md border border-dashed border-border p-4 text-center hover:bg-muted/50 has-focus-visible:border-ring has-focus-visible:ring-3 has-focus-visible:ring-ring/50 data-dragging:border-primary data-dragging:bg-muted">
                            <input id="signature_file" name="signature_file" type="file" class="sr-only" accept="image/png,image/jpeg">
                            <x-ui-icon name="upload" />
                            <span class="text-sm font-medium">Drag and drop your signature, or click to browse</span>
                            <span class="text-xs text-muted-foreground">PNG or JPG, up to 2 MB.</span>
                        </label>

                        <div class="attachment w-full" data-signature-preview hidden>
                            <figure>
                                <button type="button" class="size-full cursor-zoom-in" aria-label="Preview selected file" data-signature-open>
                                    <img alt="" class="size-full bg-white object-contain!">
                                </button>
                            </figure>
                            <section><span data-signature-name aria-live="polite"></span></section>
                            <div>
                                <button type="button" class="btn" data-variant="ghost" data-size="icon-sm" aria-label="Remove selected file" data-signature-remove>
                                    <x-ui-icon name="x" />
                                </button>
                            </div>
                        </div>
                        @error('signature_file')
                            <p class="text-sm text-destructive" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <dialog data-signature-modal aria-label="Signature preview"
                    class="m-auto w-[min(48rem,calc(100vw-2rem))] rounded-xl border border-border bg-card p-4 text-card-foreground shadow-lg backdrop:bg-black/50">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h3 class="min-w-0 truncate font-semibold" data-signature-title></h3>
                        <button type="button" class="btn" data-variant="ghost" data-size="icon-sm" aria-label="Close preview" data-signature-close>
                            <x-ui-icon name="x" />
                        </button>
                    </div>
                    <img alt="" class="max-h-[70vh] w-full rounded-md bg-white object-contain" data-signature-full>
                </dialog>
            </section>

            <button type="submit" class="btn" data-variant="primary">Save changes</button>
        </form>

        <form id="remove-signature" method="POST" action="{{ route('app.profile.signature.destroy') }}"
            onsubmit="return confirm('Remove your signature?')">
            @csrf
            @method('DELETE')
        </form>
    </div>
</x-layouts.app>
