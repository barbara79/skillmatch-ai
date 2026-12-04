<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Enums\CvDocumentType;

class CandidateProfile extends Model
{
    protected $fillable = [
        'user_id',
        'headline',
        'professional_summary',
        'current_city',
        'current_country',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cvDocuments(): HasMany
    {
        return $this->hasMany(CvDocument::class);
    }

    public function masterCv(): HasOne
    {
        return $this->hasOne(CvDocument::class)
            ->where('document_type', CvDocumentType::MASTER->value);
    }
}