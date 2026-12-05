<?php

namespace Tests\Feature\Jobs;

use App\AI\Agents\CvExtractorAgent;
use App\Enums\CvDocumentType;
use App\Enums\CvProcessingStatus;
use App\Jobs\ExtractCvDocument;
use App\Models\CandidateProfile;
use App\Models\CvDocument;
use App\Models\User;
use App\Services\CvDocumentExtractionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ExtractCvDocumentTest extends TestCase
{
    use RefreshDatabase;

    private CvDocument $document;

    protected function setUp(): void
    {
        parent::setUp();

        $profile = User::factory()
            ->create()
            ->candidateProfile()
            ->create();

        $this->document = $profile->cvDocuments()->create([
            'document_type' => CvDocumentType::MASTER,
            'original_filename' => 'master-cv.pdf',
            'disk' => 'candidate_documents',
            'path' => 'candidate-1/master-cv.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 100,
            'processing_status' => CvProcessingStatus::PENDING,
        ]);
    }

    public function test_it_extracts_text_and_marks_the_document_as_completed(): void
    {
        $extractor = Mockery::mock(CvDocumentExtractionService::class);

        $extractor->shouldReceive('extract')
            ->once()
            ->with(Mockery::on(
                fn (CvDocument $document) => $document->id === $this->document->id
            ))
            ->andReturn('Senior PHP developer with Laravel experience.');

        $this->app->instance(CvDocumentExtractionService::class, $extractor);

        $cvExtractor = Mockery::mock(CvExtractorAgent::class);

        $cvExtractor->shouldReceive('extract')
            ->once()
            ->with('Senior PHP developer with Laravel experience.')
            ->andReturn($this->validStructuredData());

        (new ExtractCvDocument($this->document->id))
             ->handle($extractor, $cvExtractor);

        $this->document->refresh();

        $this->assertSame(
            CvProcessingStatus::COMPLETED,
            $this->document->processing_status
        );

        $this->assertSame(
            'Senior PHP developer with Laravel experience.',
            $this->document->extracted_text
        );

        $this->assertSame(
            $this->validStructuredData(),
            $this->document->extracted_data
        );

        $this->assertSame(
            '1.0',
            $this->document->extraction_schema_version
        );

        $this->assertNotNull($this->document->extracted_at);
    }

    public function test_extraction_exception_propagates_and_leaves_the_document_processing(): void
    {
        $extractor = Mockery::mock(CvDocumentExtractionService::class);

        $extractor->shouldReceive('extract')
            ->once()
            ->andThrow(new RuntimeException('Extraction failed'));

        $cvExtractor = Mockery::mock(CvExtractorAgent::class);
        $cvExtractor->shouldNotReceive('extract');

        $job = (new ExtractCvDocument($this->document->id));

        try {
            $job->handle($extractor, $cvExtractor);
            $this->fail('Expected the first extraction attempt to throw.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Extraction failed', $exception->getMessage());
        }

        $this->document->refresh();

        $this->assertSame(
            CvProcessingStatus::PROCESSING,
            $this->document->processing_status
        );
    }

    public function test_a_subsequent_successful_attempt_marks_the_document_as_completed(): void
    {
        $extractor = Mockery::mock(CvDocumentExtractionService::class);
        $cvExtractor = Mockery::mock(CvExtractorAgent::class);

        $extractor->shouldReceive('extract')
            ->twice()
            ->andReturnUsing(
                fn () => throw new RuntimeException('Temporary extraction failure'),
                fn () => 'Recovered extraction result.'
            );

        $cvExtractor->shouldReceive('extract')
            ->once()
            ->with('Recovered extraction result.')
            ->andReturn($this->validStructuredData());

        $job = new ExtractCvDocument($this->document->id);

        try {
            $job->handle($extractor, $cvExtractor);
            $this->fail('Expected the first extraction attempt to throw.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Temporary extraction failure', $exception->getMessage());
        }

        $this->assertSame(
            CvProcessingStatus::PROCESSING,
            $this->document->fresh()->processing_status
        );

        $job->handle($extractor, $cvExtractor);

        $this->assertSame(
            CvProcessingStatus::COMPLETED,
            $this->document->fresh()->processing_status
        );
        $this->assertSame('Recovered extraction result.', $this->document->fresh()->extracted_text);
        $this->assertNotNull($this->document->fresh()->extracted_at);
    }

    public function test_failed_marks_an_unsuccessful_document_as_failed(): void
    {
        $job = new ExtractCvDocument($this->document->id);

        $job->failed(new RuntimeException('All attempts failed'));

        $this->assertSame(
            CvProcessingStatus::FAILED,
            $this->document->fresh()->processing_status
        );
    }

    public function test_failed_does_not_overwrite_a_completed_document(): void
    {
        $this->document->update([
            'processing_status' => CvProcessingStatus::COMPLETED,
            'extracted_text' => 'Already extracted',
        ]);

        $job = new ExtractCvDocument($this->document->id);

        $job->failed(new RuntimeException('Stale failure callback'));

        $this->assertSame(
            CvProcessingStatus::COMPLETED,
            $this->document->fresh()->processing_status
        );
        $this->assertSame('Already extracted', $this->document->fresh()->extracted_text);
    }

    public function test_it_does_not_reprocess_a_completed_document(): void
    {
        $this->document->update([
            'processing_status' => CvProcessingStatus::COMPLETED,
            'extracted_text' => 'Already extracted',
        ]);

        $extractor = Mockery::mock(CvDocumentExtractionService::class);
        $extractor->shouldNotReceive('extract');

        $cvExtractor = Mockery::mock(CvExtractorAgent::class);
        $cvExtractor->shouldNotReceive('extract');

        (new ExtractCvDocument($this->document->id))
            ->handle($extractor, $cvExtractor);

        $this->assertSame(
            'Already extracted',
            $this->document->fresh()->extracted_text
        );
    }

    private function validStructuredData(): array
    {
        return [
            'schema_version' => '1.0',
            'professional_profile' => [
                'headline' => 'PHP Backend Developer',
                'summary' => 'Backend developer with PHP experience.',
                'seniority' => 'senior',
            ],
            'experiences' => [],
            'skills' => [],
            'projects' => [],
            'education' => [],
            'languages' => [],
            'certifications' => [],
            'uncertainties' => [],
        ];
    }
}
