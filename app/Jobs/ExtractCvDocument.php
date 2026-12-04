<?php

namespace App\Jobs;

use App\Models\CvDocument;
use App\Services\CvDocumentExtractionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Enums\CvProcessingStatus;
use Throwable;

class ExtractCvDocument implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public array $backoff = [10, 30, 60];

    public function __construct(
        public readonly int $cvDocumentId
    ) {}

    public function handle(
        CvDocumentExtractionService $extractor
    ): void {
        $document = CvDocument::findOrFail($this->cvDocumentId);

        if ($document->processing_status === CvProcessingStatus::COMPLETED) {
            return;
        }

        $document->update([
            'processing_status' => 'processing',
        ]);

        try {
            $extractedText = $extractor->extract($document);

            $document->update([
                'extracted_text' => $extractedText,
                'processing_status' => 'completed',
                'extracted_at' => now(),
            ]);
        } catch (Throwable $exception) {
            $document->update([
                'processing_status' => 'failed',
            ]);

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        CvDocument::query()
            ->whereKey($this->cvDocumentId)
            ->where('processing_status', '!=', 'completed')
            ->update([
                'processing_status' => 'failed',
            ]);
    }
}