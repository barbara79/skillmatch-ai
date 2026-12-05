<?php

namespace Tests\Feature\AI\Providers;

use App\AI\Providers\GeminiStructuredOutputProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Illuminate\Http\Client\RequestException;
use UnexpectedValueException;

class GeminiStructuredOutputProviderTest extends TestCase
{
    public function test_it_returns_decoded_structured_json_from_interactions_api(): void
    {
        $expected = [
            'schema_version' => '1.0',
            'professional_profile' => [
                'headline' => 'PHP Backend Developer',
                'summary' => 'Backend developer with PHP experience.',
                'seniority' => 'senior',
            ],
            'experiences' => [],
            'skills' => [],
            'projects' => [],
            'education' => [],
            'languages' => [],
            'certifications' => [],
            'uncertainties' => [],
        ];

        config([
            'ai.providers.gemini.model' => 'gemini-3.5-flash-lite',
            'ai.providers.gemini.api_key' => 'test-api-key',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/interactions'
                => Http::response([
                    'steps' => [
                        [
                            'type' => 'model_output',
                            'content' => [
                                [
                                    'type' => 'text',
                                    'text' => json_encode(
                                        $expected,
                                        JSON_THROW_ON_ERROR
                                    ),
                                ],
                            ],
                        ],
                    ],
                ], 200),
        ]);

        $provider = new GeminiStructuredOutputProvider();

        $result = $provider->generateStructuredOutput(
            'You are a CV extractor.',
            'Extract this CV.',
            ['type' => 'object']
        );

        $this->assertSame($expected, $result);

        Http::assertSent(function (Request $request): bool {
            return $request->url()
                === 'https://generativelanguage.googleapis.com/v1beta/interactions'
                && $request->hasHeader(
                    'x-goog-api-key',
                    'test-api-key'
                )
                && $request['model'] === 'gemini-3.5-flash-lite'
                && $request['store'] === false
                && $request['system_instruction'] === 'You are a CV extractor.'
                && $request['input'] === 'Extract this CV.';
        });
    }


    public function test_it_throws_when_gemini_returns_an_http_error(): void
    {
        config([
            'ai.providers.gemini.model' => 'gemini-3.5-flash-lite',
            'ai.providers.gemini.api_key' => 'test-api-key',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/interactions'
                => Http::response([
                    'error' => [
                        'message' => 'Rate limit exceeded.',
                    ],
                ], 429),
        ]);

        $provider = new GeminiStructuredOutputProvider();

        $this->expectException(RequestException::class);

        $provider->generateStructuredOutput(
            'System prompt',
            'User prompt',
            ['type' => 'object']
        );
    }

    public function test_it_throws_when_gemini_returns_invalid_json(): void
    {
        config([
            'ai.providers.gemini.model' => 'gemini-3.5-flash-lite',
            'ai.providers.gemini.api_key' => 'test-api-key',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/interactions'
                => Http::response([
                    'steps' => [
                        [
                            'type' => 'model_output',
                            'content' => [
                                [
                                    'type' => 'text',
                                    'text' => '{invalid json',
                                ],
                            ],
                        ],
                    ],
                ], 200),
        ]);

        $provider = new GeminiStructuredOutputProvider();

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Gemini returned invalid JSON.');

        $provider->generateStructuredOutput(
            'System prompt',
            'User prompt',
            ['type' => 'object']
        );
    }

    public function test_it_throws_when_gemini_returns_no_text_output(): void
    {
        config([
            'ai.providers.gemini.model' => 'gemini-3.5-flash-lite',
            'ai.providers.gemini.api_key' => 'test-api-key',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/interactions'
                => Http::response([
                    'steps' => [],
                ], 200),
        ]);

        $provider = new GeminiStructuredOutputProvider();

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage(
            'Gemini returned no structured text output.'
        );

        $provider->generateStructuredOutput(
            'System prompt',
            'User prompt',
            ['type' => 'object']
        );
    }

}
