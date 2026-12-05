<?php

namespace Tests\Unit\AI\Schemas;

use App\AI\Schemas\CV\CvExtractionSchema;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CvExtractionSchemaTest extends TestCase
{
    public function test_valid_cv_extraction_data_passes_validation(): void
    {
        $validator = Validator::make(
            $this->validCvData(),
            CvExtractionSchema::rules()
        );

        $this->assertTrue(
            $validator->passes(),
            json_encode($validator->errors()->toArray(), JSON_PRETTY_PRINT)
        );
    }

    public function test_missing_required_section_fails_validation(): void
    {
        $data = $this->validCvData();

        unset($data['experiences']);

        $validator = Validator::make(
            $data,
            CvExtractionSchema::rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey(
            'experiences',
            $validator->errors()->toArray()
        );
    }

    public function test_invalid_seniority_fails_validation(): void
    {
        $data = $this->validCvData();

        $data['professional_profile']['seniority'] = 'guru';

        $validator = Validator::make(
            $data,
            CvExtractionSchema::rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey(
            'professional_profile.seniority',
            $validator->errors()->toArray()
        );
    }

    public function test_skill_without_evidence_fails_validation(): void
    {
        $data = $this->validCvData();

        $data['skills'][0]['evidence'] = [];

        $validator = Validator::make(
            $data,
            CvExtractionSchema::rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey(
            'skills.0.evidence',
            $validator->errors()->toArray()
        );
    }

    public function test_invalid_skill_proficiency_fails_validation(): void
    {
        $data = $this->validCvData();

        $data['skills'][0]['proficiency'] = 'guru';

        $validator = Validator::make(
            $data,
            CvExtractionSchema::rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey(
            'skills.0.proficiency',
            $validator->errors()->toArray()
        );
    }

    public function test_unsupported_schema_version_fails_validation(): void
    {
        $data = $this->validCvData();

        $data['schema_version'] = '2.0';

        $validator = Validator::make(
            $data,
            CvExtractionSchema::rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey(
            'schema_version',
            $validator->errors()->toArray()
        );
    }

    private function validCvData(): array
    {
        return [
            'schema_version' => '1.0',

            'professional_profile' => [
                'headline' => 'Senior Backend Developer',
                'summary' => 'Experienced PHP developer.',
                'seniority' => 'senior',
            ],

            'experiences' => [
                [
                    'company' => 'Example Company',
                    'position' => 'Backend Developer',
                    'start_date' => '2020-01',
                    'end_date' => '2024-12',
                    'is_current' => false,
                    'responsibilities' => [
                        'Developed backend applications.',
                    ],
                    'achievements' => [
                        'Improved application performance.',
                    ],
                    'technologies' => ['PHP', 'Laravel'],
                    'evidence' => [
                        [
                            'source_section' => 'experience',
                            'source_reference' => 'experience_1',
                            'text' => 'Developed backend applications using PHP.',
                        ],
                    ],
                ],
            ],

            'skills' => [
                [
                    'name' => 'PHP',
                    'category' => 'programming_language',
                    'proficiency' => null,
                    'evidence' => [
                        [
                            'source_section' => 'experience',
                            'source_reference' => 'experience_1',
                            'text' => 'Developed backend applications using PHP.',
                        ],
                    ],
                ],
            ],

            'projects' => [],
            'education' => [],
            'languages' => [],
            'certifications' => [],
            'uncertainties' => [],
        ];
    }
}
