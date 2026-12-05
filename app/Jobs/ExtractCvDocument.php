<?php

namespace App\Jobs;

use App\AI\Agents\CvExtractorAgent;
use App\Enums\CvProcessingStatus;
use App\Models\CvDocument;
use App\Services\CvDocumentExtractionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ExtractCvDocument implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public array $backoff = [10, 30];

    public function __construct(
        public readonly int $cvDocumentId
    ) {}

    public function handle(
        CvDocumentExtractionService $textExtractor,
        CvExtractorAgent $cvExtractor
    ): void {
        $document = CvDocument::findOrFail($this->cvDocumentId);

        if ($document->processing_status === CvProcessingStatus::COMPLETED) {
            return;
        }

        $document->update([
            'processing_status' => CvProcessingStatus::PROCESSING,
        ]);

        // Step 1: Extract the raw text from the uploaded file.
        $extractedText = $textExtractor->extract($document);

        // Step 2: Generate and validate the structured CV data.
        $structuredData = $cvExtractor->extract($extractedText);

        // Step 3: Persist the results only after both steps succeed.
        $document->update([
            'extracted_text' => $extractedText,
            'extracted_data' => $structuredData,
            'extraction_schema_version' => $structuredData['schema_version'],
            'extracted_at' => now(),
            'processing_status' => CvProcessingStatus::COMPLETED,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        CvDocument::query()
            ->whereKey($this->cvDocumentId)
            ->where(
                'processing_status',
                '!=',
                CvProcessingStatus::COMPLETED->value
            )
            ->update([
                'processing_status' => CvProcessingStatus::FAILED,
            ]);
    }
}
