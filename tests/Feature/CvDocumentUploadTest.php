<?php

namespace Tests\Feature;

use App\Enums\CvDocumentType;
use App\Enums\CvProcessingStatus;
use App\Models\CandidateProfile;
use App\Models\CvDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Queue;
use App\Jobs\ExtractCvDocument;
use Tests\TestCase;

class CvDocumentUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('candidate_documents');
    }

    public function test_authenticated_user_can_upload_a_master_cv(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $file = UploadedFile::fake()->createWithContent(
            'master-cv.pdf',
            "%PDF-1.4\nTest PDF content"
        );

        $response = $this->actingAs($user)->post(
            route('cv-documents.store'),
            [
                'file' => $file,
                'document_type' => CvDocumentType::MASTER->value,
            ]
        );

        $response->assertSessionHasNoErrors();

        $profile = $user->fresh()->candidateProfile;

        $this->assertNotNull($profile);

        $document = $profile->masterCv;

        $this->assertNotNull($document);
        $this->assertEquals('master-cv.pdf', $document->original_filename);
        $this->assertEquals(
            CvProcessingStatus::PENDING,
            $document->processing_status
        );

        Storage::disk('candidate_documents')
            ->assertExists($document->path);
    }

    public function test_user_cannot_upload_an_unsupported_file(): void
    {
        $user = User::factory()->create();

        $file = UploadedFile::fake()->create(
            'resume.txt',
            100,
            'text/plain'
        );

        $response = $this->actingAs($user)->post(
            route('cv-documents.store'),
            [
                'file' => $file,
                'document_type' => CvDocumentType::MASTER->value,
            ]
        );

        $response->assertSessionHasErrors('file');

        $this->assertDatabaseCount('cv_documents', 0);
    }

    public function test_user_cannot_upload_a_file_larger_than_10_mb(): void
    {
        $user = User::factory()->create();

        $file = UploadedFile::fake()->create(
            'large-cv.pdf',
            11000,
            'application/pdf'
        );

        $response = $this->actingAs($user)->post(
            route('cv-documents.store'),
            [
                'file' => $file,
                'document_type' => CvDocumentType::MASTER->value,
            ]
        );

        $response->assertSessionHasErrors('file');

        $this->assertDatabaseCount('cv_documents', 0);
    }

    public function test_user_cannot_upload_a_second_master_cv(): void
    {
        $user = User::factory()->create();

        $profile = CandidateProfile::create([
            'user_id' => $user->id,
        ]);

        $profile->cvDocuments()->create([
            'document_type' => CvDocumentType::MASTER,
            'original_filename' => 'existing-cv.pdf',
            'disk' => 'candidate_documents',
            'path' => 'existing-cv.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1000,
            'processing_status' => CvProcessingStatus::PENDING,
        ]);

        $file = UploadedFile::fake()->createWithContent(
            'another-cv.pdf',
            "%PDF-1.4\nAnother PDF"
        );

        $response = $this->actingAs($user)->post(
            route('cv-documents.store'),
            [
                'file' => $file,
                'document_type' => CvDocumentType::MASTER->value,
            ]
        );

        $response->assertSessionHasErrors('document_type');

        $this->assertDatabaseCount('cv_documents', 1);
    }

    public function test_guest_cannot_upload_a_cv(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'master-cv.pdf',
            "%PDF-1.4\nTest PDF content"
        );

        $response = $this->post(
            route('cv-documents.store'),
            [
                'file' => $file,
                'document_type' => CvDocumentType::MASTER->value,
            ]
        );

        $response->assertRedirect(route('login'));

        $this->assertDatabaseCount('cv_documents', 0);
    }

    public function test_owner_can_download_their_cv(): void
    {
        $user = User::factory()->create();

        $profile = CandidateProfile::create([
            'user_id' => $user->id,
        ]);

        $path = "candidate-{$profile->id}/master-cv.pdf";

        Storage::disk('candidate_documents')->put(
            $path,
            '%PDF-1.4 Test PDF content'
        );

        $document = $profile->cvDocuments()->create([
            'document_type' => CvDocumentType::MASTER,
            'original_filename' => 'master-cv.pdf',
            'disk' => 'candidate_documents',
            'path' => $path,
            'mime_type' => 'application/pdf',
            'file_size' => 100,
            'processing_status' => CvProcessingStatus::PENDING,
        ]);

        $response = $this->actingAs($user)->get(
            route('cv-documents.download', $document)
        );

        $response->assertOk();
        $response->assertDownload('master-cv.pdf');
    }

    public function test_user_cannot_download_another_users_cv(): void
    {
        $owner = User::factory()->create();
        $anotherUser = User::factory()->create();

        $profile = CandidateProfile::create([
            'user_id' => $owner->id,
        ]);

        $path = "candidate-{$profile->id}/master-cv.pdf";

        Storage::disk('candidate_documents')->put(
            $path,
            '%PDF-1.4 Test PDF content'
        );

        $document = $profile->cvDocuments()->create([
            'document_type' => CvDocumentType::MASTER,
            'original_filename' => 'master-cv.pdf',
            'disk' => 'candidate_documents',
            'path' => $path,
            'mime_type' => 'application/pdf',
            'file_size' => 100,
            'processing_status' => CvProcessingStatus::PENDING,
        ]);

        $response = $this->actingAs($anotherUser)->get(
            route('cv-documents.download', $document)
        );

        $response->assertNotFound();
    }

    public function test_download_returns_404_when_file_is_missing(): void
    {
        $user = User::factory()->create();

        $profile = CandidateProfile::create([
            'user_id' => $user->id,
        ]);

        $document = $profile->cvDocuments()->create([
            'document_type' => CvDocumentType::MASTER,
            'original_filename' => 'missing-cv.pdf',
            'disk' => 'candidate_documents',
            'path' => "candidate-{$profile->id}/missing-cv.pdf",
            'mime_type' => 'application/pdf',
            'file_size' => 100,
            'processing_status' => CvProcessingStatus::PENDING,
        ]);

        $response = $this->actingAs($user)->get(
            route('cv-documents.download', $document)
        );

        $response->assertNotFound();
    }
}