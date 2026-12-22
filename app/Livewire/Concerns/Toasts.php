<?php

namespace App\Livewire\Concerns;

trait Toasts
{
    /** @param  'success'|'failed'|'warning'|'info'  $type */
    public function toast(string $message, string $type = 'success', ?string $body = null): void
    {
        $this->dispatch('toast', message: $message, type: $type, body: $body);
    }

    /** @param  'success'|'failed'|'warning'|'info'  $type */
    public function flashToast(string $message, string $type = 'success', ?string $body = null): void
    {
        session()->flash('toast', compact('message', 'type', 'body'));
    }
}
