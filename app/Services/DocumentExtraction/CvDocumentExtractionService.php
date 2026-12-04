<?php

namespace App\Services;

use App\Models\CvDocument;
use App\Services\DocumentExtraction\DocxTextExtractor;
use App\Services\DocumentExtraction\PdfTextExtractor;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class CvDocumentExtractionService
{
    public function __construct(
        private PdfTextExtractor $pdfExtractor,
        private DocxTextExtractor $docxExtractor,
    ) {}

    public function extract(CvDocument $document): string
    {
        $path = Storage::disk($document->disk)
            ->path($document->path);

        return match ($document->mime_type) {
            'application/pdf' => $this->pdfExtractor->extract($path),

            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                => $this->docxExtractor->extract($path),

            default => throw new RuntimeException(
                "Unsupported CV document MIME type: {$document->mime_type}"
            ),
        };
    }
}