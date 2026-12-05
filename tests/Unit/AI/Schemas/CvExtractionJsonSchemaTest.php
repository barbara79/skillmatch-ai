<?php

namespace Tests\Unit\AI\Schemas;

use App\AI\Schemas\CV\CvExtractionJsonSchema;
use App\AI\Schemas\CV\CvExtractionSchema;
use PHPUnit\Framework\TestCase;

class CvExtractionJsonSchemaTest extends TestCase
{
    public function test_it_defines_the_expected_schema_version(): void
    {
        $schema = CvExtractionJsonSchema::definition();

        $this->assertSame(
            [CvExtractionSchema::VERSION],
            $schema['properties']['schema_version']['enum']
        );
    }

    public function test_all_top_level_sections_are_required(): void
    {
        $schema = CvExtractionJsonSchema::definition();

        $this->assertSame(
            [
                'schema_version',
                'professional_profile',
                'experiences',
                'skills',
                'projects',
                'education',
                'languages',
                'certifications',
                'uncertainties',
            ],
            $schema['required']
        );
    }

    public function test_evidence_is_required_for_experience_items(): void
    {
        $schema = CvExtractionJsonSchema::definition();

        $experience = $schema['properties']['experiences']['items'];

        $this->assertContains(
            'evidence',
            $experience['required']
        );

        $this->assertSame(
            1,
            $experience['properties']['evidence']['minItems']
        );
    }

    public function test_unknown_properties_are_not_allowed(): void
    {
        $schema = CvExtractionJsonSchema::definition();

        $this->assertFalse($schema['additionalProperties']);
        $this->assertFalse(
            $schema['properties']['skills']['items']['additionalProperties']
        );
    }

    public function test_nullable_seniority_allows_null(): void
    {
        $schema = CvExtractionJsonSchema::definition();

        $seniority = $schema['properties']['professional_profile']
            ['properties']['seniority'];

        $this->assertContains('null', $seniority['type']);
        $this->assertContains(null, $seniority['enum']);
    }
}
