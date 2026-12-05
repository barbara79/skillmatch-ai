<?php

namespace Tests\Feature\AI\Agents;

use App\AI\Agents\CvExtractorAgent;
use App\AI\Contracts\StructuredOutputProvider;
use App\AI\Schemas\CV\CvExtractionJsonSchema;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class CvExtractorAgentTest extends TestCase
{
    public function test_it_passes_the_cv_to_the_provider_and_returns_validated_data(): void
    {
        $cvText = 'PHP developer with Laravel experience.';

        $expected = $this->validCvData();

        $provider = Mockery::mock(StructuredOutputProvider::class);

        $provider->shouldReceive('generateStructuredOutput')
            ->once()
            ->withArgs(function (
                string $systemPrompt,
                string $userPrompt,
                array $schema
            ) use ($cvText) {
                return str_contains($systemPrompt, 'professional CV')
                    && str_contains($userPrompt, $cvText)
                    && $schema === CvExtractionJsonSchema::definition();
            })
            ->andReturn($expected);

        $agent = new CvExtractorAgent($provider);

        $result = $agent->extract($cvText);

        $this->assertSame($expected, $result);
    }

    public function test_it_rejects_empty_cv_text(): void
    {
        $provider = Mockery::mock(StructuredOutputProvider::class);

        $provider->shouldNotReceive('generateStructuredOutput');

        $agent = new CvExtractorAgent($provider);

        $this->expectException(\InvalidArgumentException::class);

        $agent->extract('   ');
    }

    public function test_it_rejects_invalid_provider_output(): void
    {
        $provider = Mockery::mock(StructuredOutputProvider::class);

        $invalidData = $this->validCvData();
        $invalidData['skills'] = [
            [
                'name' => 'PHP',
                'category' => 'Programming language',
                'proficiency' => 'super-expert',
                'evidence' => [],
            ],
        ];

        $provider->shouldReceive('generateStructuredOutput')
            ->once()
            ->andReturn($invalidData);

        $agent = new CvExtractorAgent($provider);

        $this->expectException(ValidationException::class);

        $agent->extract('PHP developer CV');
    }

    public function test_it_rejects_unexpected_top_level_fields(): void
    {
        $provider = Mockery::mock(StructuredOutputProvider::class);

        $data = $this->validCvData();
        $data['invented_field'] = 'unexpected';

        $provider->shouldReceive('generateStructuredOutput')
            ->once()
            ->andReturn($data);

        $agent = new CvExtractorAgent($provider);

        $this->expectException(ValidationException::class);

        $agent->extract('PHP developer CV');
    }

    private function validCvData(): array
    {
        return [
            'schema_version' => '1.0',
            'professional_profile' => [
                'headline' => 'PHP Developer',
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
    }
}
