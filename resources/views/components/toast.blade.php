@props([
    'message' => null,
    'type' => 'success',
    'duration' => 5000,
])

@php
    $isFailed = in_array($type, ['failed', 'error'], true);
    $category = $isFailed ? 'failed' : 'success';
    $icon = $isFailed ? 'circle-alert' : 'check';
@endphp

@if (filled($message))
    <ol class="toaster" role="list" aria-label="Notifications" data-align="center">
        <li class="toast" data-category="{{ $category }}" data-duration="{{ $duration }}">
            <div class="toast-content" role="{{ $isFailed ? 'alert' : 'status' }}" aria-atomic="true">
                <x-ui-icon :name="$icon" />
                <section>
                    <p>{{ $message }}</p>
                </section>
            </div>
        </li>
    </ol>
@endif
