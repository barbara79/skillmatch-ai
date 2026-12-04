<?php

namespace Tests\Unit\Services\DocumentExtraction;

use App\Services\DocumentExtraction\DocxTextExtractor;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class DocxTextExtractorTest extends TestCase
{
    public function test_it_rejects_a_missing_file(): void
    {
        $extractor = new DocxTextExtractor();

        $this->expectException(RuntimeException::class);

        $extractor->extract('/nonexistent/cv.docx');
    }
}
