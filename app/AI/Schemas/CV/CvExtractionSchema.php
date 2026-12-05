<?php

namespace App\AI\Schemas\CV;

class CvExtractionSchema
{
    public const VERSION = '1.0';

    public static function rules(): array
    {
        return array_merge(
            [
                'schema_version' => ['required', 'string', 'in:' . self::VERSION],

                'professional_profile' => ['required', 'array:headline,summary,seniority'],
                'professional_profile.headline' => ['present', 'nullable', 'string', 'max:255'],
                'professional_profile.summary' => ['present', 'nullable', 'string', 'max:3000'],
                'professional_profile.seniority' => [
                    'present',
                    'nullable',
                    'string',
                    'in:intern,junior,mid,senior,lead,principal,executive',
                ],

                'experiences' => ['present', 'array'],
                'experiences.*' => [
                    'required',
                    'array:company,position,start_date,end_date,is_current,responsibilities,achievements,technologies,evidence',
                ],
                'experiences.*.company' => ['present', 'nullable', 'string', 'max:255'],
                'experiences.*.position' => ['required', 'string', 'max:255'],
                'experiences.*.start_date' => ['present', 'nullable', 'string', 'max:100'],
                'experiences.*.end_date' => ['present', 'nullable', 'string', 'max:100'],
                'experiences.*.is_current' => ['present', 'nullable', 'boolean'],
                'experiences.*.responsibilities' => ['present', 'array'],
                'experiences.*.responsibilities.*' => ['required', 'string'],
                'experiences.*.achievements' => ['present', 'array'],
                'experiences.*.achievements.*' => ['required', 'string'],
                'experiences.*.technologies' => ['present', 'array'],
                'experiences.*.technologies.*' => ['required', 'string'],

                'skills' => ['present', 'array'],
                'skills.*' => ['required', 'array:name,category,proficiency,evidence'],
                'skills.*.name' => ['required', 'string', 'max:150'],
                'skills.*.category' => ['present', 'nullable', 'string', 'max:100'],
                'skills.*.proficiency' => [
                    'present',
                    'nullable',
                    'string',
                    'in:beginner,intermediate,advanced,expert',
                ],

                'projects' => ['present', 'array'],
                'projects.*' => ['required', 'array:name,description,technologies,evidence'],
                'projects.*.name' => ['required', 'string', 'max:255'],
                'projects.*.description' => ['present', 'nullable', 'string'],
                'projects.*.technologies' => ['required', 'array'],
                'projects.*.technologies.*' => ['required', 'string'],

                'education' => ['present', 'array'],
                'education.*' => [
                    'required',
                    'array:institution,qualification,field_of_study,start_date,end_date,evidence',
                ],
                'education.*.institution' => ['present', 'nullable', 'string', 'max:255'],
                'education.*.qualification' => ['present', 'nullable', 'string', 'max:255'],
                'education.*.field_of_study' => ['present', 'nullable', 'string', 'max:255'],
                'education.*.start_date' => ['present', 'nullable', 'string', 'max:100'],
                'education.*.end_date' => ['present', 'nullable', 'string', 'max:100'],

                'languages' => ['present', 'array'],
                'languages.*' => ['required', 'array:language,proficiency,evidence'],
                'languages.*.language' => ['required', 'string', 'max:100'],
                'languages.*.proficiency' => ['present', 'nullable', 'string', 'max:100'],

                'certifications' => ['present', 'array'],
                'certifications.*' => ['required', 'array:name,issuer,date,evidence'],
                'certifications.*.name' => ['required', 'string', 'max:255'],
                'certifications.*.issuer' => ['present', 'nullable', 'string', 'max:255'],
                'certifications.*.date' => ['present', 'nullable', 'string', 'max:100'],

                'uncertainties' => ['present', 'array'],
                'uncertainties.*' => ['required', 'array:field,reason,source_text'],
                'uncertainties.*.field' => ['required', 'string', 'max:255'],
                'uncertainties.*.reason' => ['required', 'string'],
                'uncertainties.*.source_text' => ['present', 'nullable', 'string'],
            ],
            self::evidenceRules('experiences.*.evidence'),
            self::evidenceRules('skills.*.evidence'),
            self::evidenceRules('projects.*.evidence'),
            self::evidenceRules('education.*.evidence'),
            self::evidenceRules('languages.*.evidence'),
            self::evidenceRules('certifications.*.evidence'),
        );
    }

    private static function evidenceRules(string $path): array
    {
        return [
            $path => ['required', 'array', 'min:1'],
            "{$path}.*" => [
                'required',
                'array:source_section,source_reference,text',
            ],
            "{$path}.*.source_section" => [
                'required',
                'string',
                'in:experience,project,education,certification,other',
            ],
            "{$path}.*.source_reference" => [
                'present',
                'nullable',
                'string',
                'max:255',
            ],
            "{$path}.*.text" => ['required', 'string'],
        ];
    }
}