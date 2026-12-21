<?php

namespace App\Filament\Widgets;

use App\Jobs\ExportTemperaturePdf;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Widgets\Widget;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\On;

/**
 * Invisible widget on the export list pages: polls while a background PDF
 * export is pending and opens a preview dialog once it is ready.
 */
class PdfExportStatus extends Widget implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    protected string $view = 'filament.widgets.pdf-export-status';

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    /** @var array<int, string> */
    public array $pending = [];

    public ?string $readyToken = null;

    public function mount(): void
    {
        $this->pending = session('pdf_exports', []);
    }

    #[On('pdf-export-started')]
    public function track(string $token): void
    {
        $this->pending[] = $token;
        session(['pdf_exports' => $this->pending]);
    }

    public function check(): void
    {
        foreach ($this->pending as $token) {
            $state = Cache::get(ExportTemperaturePdf::CACHE_PREFIX.$token);

            if ($state === null || $state['user_id'] !== auth()->id()) {
                continue;
            }

            $this->forget($token);

            if ($state['status'] === 'failed') {
                Notification::make()->danger()->title('Export failed')->body($state['message'])->persistent()->send();

                continue;
            }

            $this->readyToken = $token;
            $this->mountAction('preview');

            return;
        }
    }

    public function previewAction(): Action
    {
        $state = $this->readyToken ? Cache::get(ExportTemperaturePdf::CACHE_PREFIX.$this->readyToken) : null;

        return Action::make('preview')
            ->modalHeading('Preview PDF')
            ->modalDescription($state
                ? new HtmlString('<span style="overflow-wrap: anywhere;">'.e($state['filename']).'</span>')
                : 'This export is no longer available.')
            ->modalContent($state ? fn (): View => view('filament.modals.pdf-preview', [
                'url' => route('pdf-exports.preview', ['token' => $this->readyToken]),
            ]) : null)
            ->modalWidth('7xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close');
    }

    private function forget(string $token): void
    {
        $this->pending = array_values(array_diff($this->pending, [$token]));
        session(['pdf_exports' => $this->pending]);
    }
}
