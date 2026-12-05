<?php

namespace App\AI\Agents;

use App\AI\Contracts\StructuredOutputProvider;
use App\AI\Prompts\CV\CvExtractionPrompt;
use App\AI\Schemas\CV\CvExtractionJsonSchema;
use App\AI\Schemas\CV\CvExtractionSchema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class CvExtractorAgent
{
    public function __construct(
        private readonly StructuredOutputProvider $provider
    ) {}

    /**
     * Extract and validate structured information from a CV.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function extract(string $cvText): array
    {
        if (trim($cvText) === '') {
            throw new InvalidArgumentException(
                'CV text cannot be empty.'
            );
        }

        $jsonSchema = CvExtractionJsonSchema::definition();

        $data = $this->provider->generateStructuredOutput(
            CvExtractionPrompt::system(),
            CvExtractionPrompt::user($cvText),
            $jsonSchema
        );

        // JSON Schema and Laravel validation have different responsibilities.
        // Explicitly reject unexpected top-level properties as well.
        $unexpectedKeys = array_diff(
            array_keys($data),
            $jsonSchema['required']
        );

        if ($unexpectedKeys !== []) {
            throw ValidationException::withMessages([
                'extraction' => [
                    'Unexpected fields returned: '
                    . implode(', ', $unexpectedKeys),
                ],
            ]);
        }

        return Validator::make(
            $data,
            CvExtractionSchema::rules()
        )->validate();
    }
}
