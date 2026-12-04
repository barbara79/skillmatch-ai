<?php

namespace Tests\Unit\Services\DocumentExtraction;

use App\Services\DocumentExtraction\PdfTextExtractor;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class PdfTextExtractorTest extends TestCase
{
    public function test_it_rejects_a_missing_file(): void
    {
        $extractor = new PdfTextExtractor();

        $this->expectException(RuntimeException::class);

        $extractor->extract('/nonexistent/cv.pdf');
    }
}
