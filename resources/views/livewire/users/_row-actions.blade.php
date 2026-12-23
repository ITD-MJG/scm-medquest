<x-confirm-dialog action="resetPassword({{ $row->getKey() }})" title="Reset Password"
    description='This will reset the password to "Scm2025!" and require the user to change it on next login.'
    confirm="Reset Password" data-variant="ghost" data-size="sm">
    Reset Password
</x-confirm-dialog>
@if (blank($row->username) || auth()->user()->hasRole('Super Admin'))
    <x-confirm-dialog action="generateUsername({{ $row->getKey() }})" title="Generate Username?"
        description="The username is replaced with one made from the name." confirm="Generate" data-variant="ghost" data-size="sm">
        Generate Username
    </x-confirm-dialog>
@endif
@if (! $row->password_change_required)
    <x-confirm-dialog action="forcePasswordChange({{ $row->getKey() }})" title="Force Password Change?"
        description="The user must change their password on next login." confirm="Force" data-variant="ghost" data-size="sm">
        Force Password Change
    </x-confirm-dialog>
@endif
@if (! $row->is(auth()->user()))
    <x-confirm-dialog action="toggleActive({{ $row->getKey() }})" title="{{ $row->is_active ? 'Deactivate' : 'Activate' }} this user?"
        description="You can change this again later." confirm="{{ $row->is_active ? 'Deactivate' : 'Activate' }}" data-variant="ghost" data-size="sm">
        {{ $row->is_active ? 'Deactivate' : 'Activate' }}
    </x-confirm-dialog>
@endif
