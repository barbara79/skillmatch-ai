<?php

namespace Tests\Feature;

use App\Models\CandidateProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CandidateProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_have_a_candidate_profile(): void
    {
        $user = User::factory()->create();

        $profile = CandidateProfile::create([
            'user_id' => $user->id,
            'headline' => 'Backend Software Engineer',
            'current_city' => 'Berlin',
            'current_country' => 'DE',
        ]);

        $this->assertInstanceOf(
            CandidateProfile::class,
            $user->candidateProfile
        );

        $this->assertEquals($profile->id, $user->candidateProfile->id);
    }

    public function test_candidate_profile_can_have_multiple_cv_documents(): void
    {
        $user = User::factory()->create();

        $profile = CandidateProfile::create([
            'user_id' => $user->id,
        ]);

        $masterCv = $profile->cvDocuments()->create([
            'document_type' => 'master',
            'original_filename' => 'master-cv.pdf',
            'path' => 'cvs/master-cv.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 102400,
        ]);

        $alternativeCv = $profile->cvDocuments()->create([
            'document_type' => 'tailored',
            'original_filename' => 'backend-cv.pdf',
            'path' => 'cvs/backend-cv.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 204800,
        ]);

        $this->assertCount(2, $profile->cvDocuments);

        $this->assertTrue(
            $profile->cvDocuments->contains('id', $masterCv->id)
        );

        $this->assertTrue(
            $profile->cvDocuments->contains('id', $alternativeCv->id)
        );
    }

    public function test_candidate_profile_can_retrieve_its_master_cv(): void
    {
        $user = User::factory()->create();

        $profile = CandidateProfile::create([
            'user_id' => $user->id,
        ]);

        $masterCv = $profile->cvDocuments()->create([
            'document_type' => 'master',
            'original_filename' => 'master-cv.pdf',
            'path' => 'cvs/master-cv.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 102400,
        ]);

        $profile->cvDocuments()->create([
            'document_type' => 'tailored',
            'original_filename' => 'backend-cv.pdf',
            'path' => 'cvs/backend-cv.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 204800,
        ]);

        $this->assertEquals($masterCv->id, $profile->masterCv->id);
    }

    public function test_deleting_user_deletes_candidate_profile_and_cv_documents(): void
    {
        $user = User::factory()->create();

        $profile = CandidateProfile::create([
            'user_id' => $user->id,
        ]);

        $profile->cvDocuments()->create([
            'document_type' => 'master',
            'original_filename' => 'master-cv.pdf',
            'path' => 'cvs/master-cv.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 102400,
        ]);

        $profile->cvDocuments()->create([
            'document_type' => 'tailored',
            'original_filename' => 'backend-cv.pdf',
            'path' => 'cvs/backend-cv.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 204800,
        ]);

        $profileId = $profile->id;

        $user->delete();

        $this->assertDatabaseMissing('candidate_profiles', [
            'id' => $profileId,
        ]);

        $this->assertDatabaseMissing('cv_documents', [
            'candidate_profile_id' => $profileId,
        ]);
    }
}