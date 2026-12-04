<?php

namespace Tests\Feature\Services;

use App\Enums\CvDocumentType;
use App\Enums\CvProcessingStatus;
use App\Jobs\ExtractCvDocument;
use App\Models\CandidateProfile;
use App\Models\User;
use App\Services\CvDocumentService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CvDocumentServiceTest extends TestCase
{
    use RefreshDatabase;

    private CvDocumentService $service;

    private CandidateProfile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('candidate_documents');
        Queue::fake();

        $user = User::factory()->create();

        $this->profile = $user->candidateProfile()->create();

        $this->service = app(CvDocumentService::class);
    }

    public function test_it_uploads_a_master_cv_and_dispatches_extraction(): void
    {
        $file = UploadedFile::fake()->create(
            'master-cv.pdf',
            100,
            'application/pdf'
        );

        $document = $this->service->upload(
            $this->profile,
            $file,
            CvDocumentType::MASTER
        );

        $this->assertDatabaseHas('cv_documents', [
            'id' => $document->id,
            'candidate_profile_id' => $this->profile->id,
            'document_type' => 'master',
            'original_filename' => 'master-cv.pdf',
            'processing_status' => 'pending',
        ]);

        Storage::disk('candidate_documents')
            ->assertExists($document->path);

        Queue::assertPushed(
            ExtractCvDocument::class,
            fn (ExtractCvDocument $job) =>
                $job->cvDocumentId === $document->id
        );
    }

    public function test_it_rejects_a_second_master_cv(): void
    {
        $firstFile = UploadedFile::fake()->create(
            'first-cv.pdf',
            100,
            'application/pdf'
        );

        $this->service->upload(
            $this->profile,
            $firstFile,
            CvDocumentType::MASTER
        );

        $secondFile = UploadedFile::fake()->create(
            'second-cv.pdf',
            100,
            'application/pdf'
        );

        try {
            $this->service->upload(
                $this->profile,
                $secondFile,
                CvDocumentType::MASTER
            );

            $this->fail('A second Master CV should not be allowed.');
        } catch (DomainException) {
            $this->assertDatabaseCount('cv_documents', 1);
        }

        $this->assertDatabaseHas('cv_documents', [
            'original_filename' => 'first-cv.pdf',
        ]);

        $this->assertDatabaseMissing('cv_documents', [
            'original_filename' => 'second-cv.pdf',
        ]);

        $this->assertSame(
            1,
            Storage::disk('candidate_documents')->allFiles(
                "candidate-{$this->profile->id}"
            ) !== [] ? count(Storage::disk('candidate_documents')->allFiles(
                "candidate-{$this->profile->id}"
            )) : 0
        );
    }

    public function test_it_replaces_the_existing_master_cv(): void
    {
        $firstFile = UploadedFile::fake()->create(
            'first-cv.pdf',
            100,
            'application/pdf'
        );

        $original = $this->service->upload(
            $this->profile,
            $firstFile,
            CvDocumentType::MASTER
        );

        $oldPath = $original->path;

        $replacementFile = UploadedFile::fake()->create(
            'updated-cv.pdf',
            120,
            'application/pdf'
        );

        $updated = $this->service->replaceMaster(
            $this->profile,
            $replacementFile
        );

        $this->assertSame($original->id, $updated->id);

        $this->assertDatabaseCount('cv_documents', 1);

        $this->assertDatabaseHas('cv_documents', [
            'id' => $original->id,
            'original_filename' => 'updated-cv.pdf',
            'document_type' => 'master',
            'processing_status' => 'pending',
        ]);

        Storage::disk('candidate_documents')
            ->assertMissing($oldPath);

        Storage::disk('candidate_documents')
            ->assertExists($updated->path);
    }

    public function test_it_deletes_a_cv_document_and_its_file(): void
    {
        $file = UploadedFile::fake()->create(
            'master-cv.pdf',
            100,
            'application/pdf'
        );

        $document = $this->service->upload(
            $this->profile,
            $file,
            CvDocumentType::MASTER
        );

        $path = $document->path;

        $this->service->delete($document);

        $this->assertDatabaseMissing('cv_documents', [
            'id' => $document->id,
        ]);

        Storage::disk('candidate_documents')
            ->assertMissing($path);
    }
}