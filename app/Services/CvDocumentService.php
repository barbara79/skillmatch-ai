<?php

namespace App\Services;

use App\Enums\CvDocumentType;
use App\Enums\CvProcessingStatus;
use App\Jobs\ExtractCvDocument;
use App\Models\CandidateProfile;
use App\Models\CvDocument;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class CvDocumentService
{
    private const STORAGE_DISK = 'candidate_documents';

    public function upload(
        CandidateProfile $profile,
        UploadedFile $file,
        CvDocumentType $documentType
    ): CvDocument {
        $path = $this->storeFile($profile, $file);

        try {
            $document = DB::transaction(function () use (
                $profile,
                $file,
                $documentType,
                $path
            ) {
                $lockedProfile = CandidateProfile::query()
                    ->lockForUpdate()
                    ->findOrFail($profile->id);

                if (
                    $documentType === CvDocumentType::MASTER
                    && $lockedProfile->masterCv()->exists()
                ) {
                    throw new DomainException(
                        'A Master CV already exists. Use the replacement operation.'
                    );
                }

                return $lockedProfile->cvDocuments()->create(
                    $this->documentAttributes($file, $path, $documentType)
                );
            });
        } catch (Throwable $exception) {
            Storage::disk(self::STORAGE_DISK)->delete($path);

            throw $exception;
        }

        // Do not delete the file if dispatch fails after the DB commit.
        ExtractCvDocument::dispatch($document->id)->afterCommit();

        return $document;
    }

    public function replaceMaster(
        CandidateProfile $profile,
        UploadedFile $file
    ): CvDocument {
        $newPath = $this->storeFile($profile, $file);
        $oldPath = null;

        try {
            $document = DB::transaction(function () use (
                $profile,
                $file,
                $newPath,
                &$oldPath
            ) {
                $lockedProfile = CandidateProfile::query()
                    ->lockForUpdate()
                    ->findOrFail($profile->id);

                $master = $lockedProfile->masterCv()->first();

                if ($master) {
                    $oldPath = $master->path;

                    $master->update(
                        $this->documentAttributes(
                            $file,
                            $newPath,
                            CvDocumentType::MASTER
                        )
                    );

                    return $master->refresh();
                }

                return $lockedProfile->cvDocuments()->create(
                    $this->documentAttributes(
                        $file,
                        $newPath,
                        CvDocumentType::MASTER
                    )
                );
            });
        } catch (Throwable $exception) {
            Storage::disk(self::STORAGE_DISK)->delete($newPath);
            throw $exception;
        }

        ExtractCvDocument::dispatch($document->id)->afterCommit();

        // The database update has committed successfully.
        if ($oldPath && $oldPath !== $newPath) {
            try {
                Storage::disk(self::STORAGE_DISK)->delete($oldPath);
            } catch (Throwable $exception) {
                Log::warning('Unable to delete the previous Master CV file.', [
                    'path' => $oldPath,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }

        return $document;
    }

    public function delete(CvDocument $document): void
    {
        $disk = $document->disk;
        $path = $document->path;

        DB::transaction(function () use ($document) {
            $document->delete();
        });

        try {
            Storage::disk($disk)->delete($path);
        } catch (Throwable $exception) {
            Log::warning('Unable to delete a CV document file.', [
                'path' => $path,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    private function storeFile(
        CandidateProfile $profile,
        UploadedFile $file
    ): string {
        $path = $file->store(
            "candidate-{$profile->id}",
            self::STORAGE_DISK
        );

        if (! $path) {
            throw new RuntimeException('Unable to store the uploaded CV.');
        }

        return $path;
    }

    private function documentAttributes(
        UploadedFile $file,
        string $path,
        CvDocumentType $documentType
    ): array {
        return [
            'document_type' => $documentType,
            'original_filename' => $file->getClientOriginalName(),
            'disk' => self::STORAGE_DISK,
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'checksum' => hash_file('sha256', $file->getRealPath()),
            'processing_status' => CvProcessingStatus::PENDING,
        ];
    }
}