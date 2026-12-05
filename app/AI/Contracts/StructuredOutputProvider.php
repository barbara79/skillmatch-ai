<?php

namespace App\AI\Contracts;

interface StructuredOutputProvider
{
    /**
     * Generate structured data using an AI model.
     *
     * @param array<string, mixed> $responseSchema
     * @return array<string, mixed>
     */
    public function generateStructuredOutput(
        string $systemPrompt,
        string $userPrompt,
        array $responseSchema
    ): array;
}
