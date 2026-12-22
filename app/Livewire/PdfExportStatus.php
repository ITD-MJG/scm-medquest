<?php

namespace App\Livewire;

use App\Jobs\ExportTemperaturePdf;
use App\Livewire\Concerns\Toasts;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/** Watches queued PDF exports and previews the finished one. */
class PdfExportStatus extends Component
{
    use Toasts;

    /** @var list<string> */
    #[Locked]
    public array $pending = [];

    #[Locked]
    public ?string $readyToken = null;

    #[Locked]
    public ?string $filename = null;

    public function mount(): void
    {
        $this->pending = session('pdf_exports', []);
    }

    #[On('pdf-export-started')]
    public function track(string $token): void
    {
        $this->remember([...$this->pending, $token]);
    }

    public function check(): void
    {
        foreach ($this->pending as $token) {
            $state = Cache::get(ExportTemperaturePdf::CACHE_PREFIX.$token);

            if ($state === null || $state['user_id'] !== auth()->id()) {
                continue;
            }

            $this->remember(array_diff($this->pending, [$token]));

            if ($state['status'] === 'failed') {
                $this->toast('Export failed', 'failed', $state['message'], persistent: true);

                continue;
            }

            $this->readyToken = $token;
            $this->filename = $state['filename'];
            $this->dispatch('pdf-preview-open');

            return;
        }
    }

    public function close(): void
    {
        $this->reset('readyToken', 'filename');
    }

    public function render(): View
    {
        return view('livewire.pdf-export-status');
    }

    private function remember(array $tokens): void
    {
        $this->pending = array_values($tokens);
        session(['pdf_exports' => $this->pending]);
    }
}
