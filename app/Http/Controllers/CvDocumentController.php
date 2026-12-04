<?php

namespace App\Http\Controllers;

use App\Enums\CvDocumentType;
use App\Http\Requests\ReplaceMasterCvRequest;
use App\Http\Requests\StoreCvDocumentRequest;
use App\Models\CvDocument;
use App\Services\CvDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class CvDocumentController extends Controller
{
    
    public function store(
        StoreCvDocumentRequest $request,
        CvDocumentService $service
    ): RedirectResponse {
        $profile = $request->user()
            ->candidateProfile()
            ->firstOrCreate();

        try {
            $service->upload(
                $profile,
                $request->file('file'),
                CvDocumentType::from(
                    $request->validated('document_type')
                )
            );
        } catch (\DomainException $exception) {
            return back()->withErrors([
                'document_type' => $exception->getMessage(),
            ]);
        }

        return back()->with('success', 'CV uploaded successfully.');
    }

    public function download(CvDocument $cvDocument)
    {
        abort_unless(
            $cvDocument->candidateProfile->user_id === auth()->id(),
            404
        );

        abort_unless(
            Storage::disk($cvDocument->disk)->exists($cvDocument->path),
            404
        );

        return Storage::disk($cvDocument->disk)->download(
            $cvDocument->path,
            $cvDocument->original_filename
        );
    }

    public function replaceMaster(
        ReplaceMasterCvRequest $request,
        CvDocumentService $service
    ): RedirectResponse {
        $profile = $request->user()
            ->candidateProfile()
            ->firstOrCreate();

        $service->replaceMaster(
            $profile,
            $request->file('file')
        );

        return back()->with('success', 'Master CV replaced successfully.');
    }
}