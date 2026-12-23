@php
    $toast = session('toast') ?? (filled(session('status')) ? ['message' => session('status'), 'type' => 'success', 'body' => null] : null);
    $category = ($toast['type'] ?? null) === 'failed' ? 'error' : ($toast['type'] ?? 'success');
    $icon = ['success' => 'check', 'error' => 'circle-alert', 'warning' => 'triangle-alert', 'info' => 'info'][$category] ?? 'info';
@endphp

{{-- Always present: app.js adds toasts here. --}}
<ol class="toaster" role="list" aria-label="Notifications" data-align="center">
    @if ($toast)
        <li class="toast" data-category="{{ $category }}" data-duration="5000">
            <div class="toast-content" role="{{ $category === 'error' ? 'alert' : 'status' }}" aria-atomic="true">
                <x-ui-icon :name="$icon" />
                <section>
                    <p>{{ $toast['message'] }}</p>
                    @if (filled($toast['body'] ?? null))
                        <p>{{ $toast['body'] }}</p>
                    @endif
                </section>
            </div>
        </li>
    @endif
    {{ $slot }}
</ol>
