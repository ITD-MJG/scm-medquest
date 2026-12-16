<?php

namespace App\Jobs;

use App\Support\TemperaturePdfExport;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Renders a bulk PDF in the background and records the outcome in the cache
 * so the requesting user's page can offer the download.
 */
class ExportTemperaturePdf implements ShouldQueue
{
    use Queueable;

    public const CACHE_PREFIX = 'pdf-export:';

    public const DISK = 'local';

    public int $tries = 1;

    public int $timeout = 600;

    /** @param array<int, int|string> $ids */
    public function __construct(
        public string $token,
        public string $type,
        public array $ids,
        public int $userId,
    ) {}

    public function handle(): void
    {
        $result = TemperaturePdfExport::render($this->type, $this->ids);

        if ($result === null) {
            $this->remember(['status' => 'failed', 'message' => 'No records found for export.']);

            return;
        }

        $this->pruneOldFiles();

        $path = "exports/{$this->token}.pdf";
        Storage::disk(self::DISK)->put($path, $result['pdf']);

        $this->remember(['status' => 'ready', 'path' => $path, 'filename' => $result['filename']]);
    }

    public function failed(Throwable $e): void
    {
        report($e);
        $this->remember(['status' => 'failed', 'message' => 'The PDF could not be generated. Please try again.']);
    }

    private function remember(array $state): void
    {
        Cache::put(self::CACHE_PREFIX.$this->token, $state + ['user_id' => $this->userId], now()->addHours(6));
    }

    /** Exports are one-shot downloads; drop anything left over from earlier than a day ago. */
    private function pruneOldFiles(): void
    {
        $disk = Storage::disk(self::DISK);

        foreach ($disk->files('exports') as $file) {
            if ($disk->lastModified($file) < now()->subDay()->getTimestamp()) {
                $disk->delete($file);
            }
        }
    }
}
