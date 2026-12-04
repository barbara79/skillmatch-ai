<?php

namespace App\Services\DocumentExtraction;

use App\Contracts\DocumentTextExtractor;
use PhpOffice\PhpWord\IOFactory;
use RuntimeException;

class DocxTextExtractor implements DocumentTextExtractor
{
    public function extract(string $path): string
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('DOCX file is not readable.');
        }

        $document = IOFactory::load($path, 'Word2007');

        $lines = [];

        foreach ($document->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                $this->extractElementText($element, $lines);
            }
        }

        $text = trim(implode("\n", $lines));

        if ($text === '') {
            throw new RuntimeException(
                'No text could be extracted from the DOCX document.'
            );
        }

        return $text;
    }

    private function extractElementText(
        object $element,
        array &$lines
    ): void {
        if (method_exists($element, 'getText')) {
            $text = $element->getText();

            if (is_string($text) && trim($text) !== '') {
                $lines[] = trim($text);
            }

            return;
        }

        if (method_exists($element, 'getElements')) {
            foreach ($element->getElements() as $child) {
                $this->extractElementText($child, $lines);
            }
        }
    }
}