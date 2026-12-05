<?php

namespace App\AI\Schemas\CV;

class CvExtractionJsonSchema
{
    public static function definition(): array
    {
        return [
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            'type' => 'object',
            'additionalProperties' => false,

            'properties' => [
                'schema_version' => [
                    'type' => 'string',
                    'enum' => [CvExtractionSchema::VERSION],
                ],

                'professional_profile' => self::object([
                    'headline' => self::string(true, 255),
                    'summary' => self::string(true, 3000),
                    'seniority' => self::string(
                        true,
                        enum: [
                            'intern',
                            'junior',
                            'mid',
                            'senior',
                            'lead',
                            'principal',
                            'executive',
                        ]
                    ),
                ]),

                'experiences' => self::arrayOfObjects([
                    'company' => self::string(true, 255),
                    'position' => self::string(maxLength: 255),
                    'start_date' => self::string(true, 100),
                    'end_date' => self::string(true, 100),
                    'is_current' => self::boolean(true),
                    'responsibilities' => self::arrayOfStrings(),
                    'achievements' => self::arrayOfStrings(),
                    'technologies' => self::arrayOfStrings(),
                    'evidence' => self::evidence(),
                ]),

                'skills' => self::arrayOfObjects([
                    'name' => self::string(maxLength: 150),
                    'category' => self::string(true, 100),
                    'proficiency' => self::string(
                        true,
                        enum: [
                            'beginner',
                            'intermediate',
                            'advanced',
                            'expert',
                        ]
                    ),
                    'evidence' => self::evidence(),
                ]),

                'projects' => self::arrayOfObjects([
                    'name' => self::string(maxLength: 255),
                    'description' => self::string(true),
                    'technologies' => self::arrayOfStrings(),
                    'evidence' => self::evidence(),
                ]),

                'education' => self::arrayOfObjects([
                    'institution' => self::string(true, 255),
                    'qualification' => self::string(true, 255),
                    'field_of_study' => self::string(true, 255),
                    'start_date' => self::string(true, 100),
                    'end_date' => self::string(true, 100),
                    'evidence' => self::evidence(),
                ]),

                'languages' => self::arrayOfObjects([
                    'language' => self::string(maxLength: 100),
                    'proficiency' => self::string(true, 100),
                    'evidence' => self::evidence(),
                ]),

                'certifications' => self::arrayOfObjects([
                    'name' => self::string(maxLength: 255),
                    'issuer' => self::string(true, 255),
                    'date' => self::string(true, 100),
                    'evidence' => self::evidence(),
                ]),

                'uncertainties' => self::arrayOfObjects([
                    'field' => self::string(maxLength: 255),
                    'reason' => self::string(),
                    'source_text' => self::string(true),
                ]),
            ],

            'required' => [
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
        ];
    }

    private static function object(array $properties): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => $properties,
            'required' => array_keys($properties),
        ];
    }

    private static function arrayOfObjects(array $properties): array
    {
        return [
            'type' => 'array',
            'items' => self::object($properties),
        ];
    }

    private static function arrayOfStrings(): array
    {
        return [
            'type' => 'array',
            'items' => ['type' => 'string'],
        ];
    }

    private static function string(
        bool $nullable = false,
        ?int $maxLength = null,
        ?array $enum = null
    ): array {
        $schema = [
            'type' => $nullable
                ? ['string', 'null']
                : 'string',
        ];

        if ($maxLength !== null) {
            $schema['maxLength'] = $maxLength;
        }

        if ($enum !== null) {
            $schema['enum'] = $nullable
                ? [...$enum, null]
                : $enum;
        }

        return $schema;
    }

    private static function boolean(bool $nullable = false): array
    {
        return [
            'type' => $nullable
                ? ['boolean', 'null']
                : 'boolean',
        ];
    }

    private static function evidence(): array
    {
        return [
            'type' => 'array',
            'minItems' => 1,
            'items' => self::object([
                'source_section' => [
                    'type' => 'string',
                    'enum' => [
                        'experience',
                        'project',
                        'education',
                        'certification',
                        'other',
                    ],
                ],
                'source_reference' => self::string(true, 255),
                'text' => self::string(),
            ]),
        ];
    }
}
