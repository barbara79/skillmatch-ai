<?php

namespace App\Services\DocumentExtraction;

use App\Contracts\DocumentTextExtractor;
use RuntimeException;
use Smalot\PdfParser\Parser;

class PdfTextExtractor implements DocumentTextExtractor
{
    public function extract(string $path): string
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('PDF file is not readable.');
        }

        $parser = new Parser();

        $pdf = $parser->parseFile($path);

        $text = trim($pdf->getText());

        if ($text === '') {
            throw new RuntimeException(
                'No text could be extracted from the PDF. It may be scanned or image-based.'
            );
        }

        return $text;
    }
}