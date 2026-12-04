<?php

namespace Tests\Unit\Services;

use App\Models\CvDocument;
use App\Services\CvDocumentExtractionService;
use App\Services\DocumentExtraction\DocxTextExtractor;
use App\Services\DocumentExtraction\PdfTextExtractor;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class CvDocumentExtractionServiceTest extends TestCase
{
    public function test_it_uses_the_pdf_extractor_for_pdf_documents(): void
    {
        Storage::fake('candidate_documents');

        Storage::disk('candidate_documents')
            ->put('test.pdf', 'fake pdf content');

        $pdfExtractor = Mockery::mock(PdfTextExtractor::class);

        $pdfExtractor->shouldReceive('extract')
            ->once()
            ->andReturn('Extracted PDF text');

        $docxExtractor = Mockery::mock(DocxTextExtractor::class);

        $docxExtractor->shouldNotReceive('extract');

        $service = new CvDocumentExtractionService(
            $pdfExtractor,
            $docxExtractor
        );

        $document = new CvDocument([
            'disk' => 'candidate_documents',
            'path' => 'test.pdf',
            'mime_type' => 'application/pdf',
        ]);

        $this->assertSame(
            'Extracted PDF text',
            $service->extract($document)
        );
    }

    public function test_it_rejects_unsupported_document_types(): void
    {
        $pdfExtractor = Mockery::mock(PdfTextExtractor::class);
        $docxExtractor = Mockery::mock(DocxTextExtractor::class);

        $service = new CvDocumentExtractionService(
            $pdfExtractor,
            $docxExtractor
        );

        $document = new CvDocument([
            'disk' => 'candidate_documents',
            'path' => 'test.txt',
            'mime_type' => 'text/plain',
        ]);

        $this->expectException(RuntimeException::class);

        $service->extract($document);
    }
}