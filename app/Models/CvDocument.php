<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\CvDocumentType;
use App\Enums\CvProcessingStatus;

class CvDocument extends Model
{
    protected $fillable = [
        'candidate_profile_id',
        'document_type',
        'original_filename',
        'disk',
        'path',
        'mime_type',
        'file_size',
        'checksum',
        'processing_status',
        'extracted_text',
        'extracted_data',
        'extraction_schema_version',
        'extracted_at',
    ];

    protected function casts(): array
    {
        return [
            'document_type' => CvDocumentType::class,
            'processing_status' => CvProcessingStatus::class,
            'extracted_data' => 'array',
            'extracted_at' => 'datetime',
        ];
    }

    public function candidateProfile(): BelongsTo
    {
        return $this->belongsTo(CandidateProfile::class);
    }
}
