<?php

namespace App\AI\Providers;

use App\AI\Contracts\StructuredOutputProvider;
use Illuminate\Support\Facades\Http;
use JsonException;
use UnexpectedValueException;

class GeminiStructuredOutputProvider implements StructuredOutputProvider
{
    private const ENDPOINT =
        'https://generativelanguage.googleapis.com/v1beta/interactions';

    public function generateStructuredOutput(
        string $systemPrompt,
        string $userPrompt,
        array $responseSchema
    ): array {
        $model = config('ai.providers.gemini.model');
        $apiKey = config('ai.providers.gemini.api_key');

        if (! is_string($model) || $model === '') {
            throw new UnexpectedValueException(
                'The Gemini model is not configured.'
            );
        }

        if (! is_string($apiKey) || $apiKey === '') {
            throw new UnexpectedValueException(
                'The Gemini API key is not configured.'
            );
        }

        $response = Http::acceptJson()
            ->withHeaders([
                'x-goog-api-key' => $apiKey,
            ])
            ->timeout(config('ai.providers.gemini.timeout', 60))
            ->post(self::ENDPOINT, [
                'model' => $model,
                'input' => $userPrompt,
                'system_instruction' => $systemPrompt,
                'response_format' => [
                    'type' => 'text',
                    'mime_type' => 'application/json',
                    'schema' => $responseSchema,
                ],
                'store' => false,
            ]);

        $response->throw();

        $payload = $response->json();

        $outputText = $payload['output_text'] ?? null;

        if (! is_string($outputText)) {
            foreach ($payload['steps'] ?? [] as $step) {
                if (($step['type'] ?? null) !== 'model_output') {
                    continue;
                }

                foreach ($step['content'] ?? [] as $content) {
                    if (
                        ($content['type'] ?? null) === 'text'
                        && is_string($content['text'] ?? null)
                    ) {
                        $outputText = $content['text'];
                        break 2;
                    }
                }
            }
        }

        if (! is_string($outputText) || trim($outputText) === '') {
            throw new UnexpectedValueException(
                'Gemini returned no structured text output.'
            );
        }

        try {
            $data = json_decode(
                $outputText,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new UnexpectedValueException(
                'Gemini returned invalid JSON.',
                previous: $exception
            );
        }

        if (! is_array($data)) {
            throw new UnexpectedValueException(
                'Gemini structured output must be a JSON object.'
            );
        }

        return $data;
    }
}
