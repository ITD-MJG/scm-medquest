@if (auth()->user() && blank(auth()->user()->signature) && ! request()->routeIs('app.profile') && ! session('signature_reminder_closed'))
    {{-- Basecoat dismisses a toast when a footer link or button is clicked. --}}
    <li class="toast" data-category="warning" data-duration="-1" data-signature-reminder>
        <div class="toast-content" role="status" aria-atomic="true">
            <x-ui-icon name="triangle-alert" />
            <section>
                <p>Add your signature</p>
                <p>Draw or upload it on your profile page.</p>
            </section>
            <footer>
                <a href="{{ route('app.profile') }}" class="btn" data-variant="outline" data-size="sm" data-toast-action>Add signature</a>
                <button type="button" class="btn" data-variant="ghost" data-size="sm" data-toast-cancel
                    data-signature-reminder-close="{{ route('app.profile.signature-reminder.close') }}">Close</button>
            </footer>
        </div>
    </li>
@endif
