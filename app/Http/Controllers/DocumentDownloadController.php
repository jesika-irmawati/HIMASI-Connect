<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentDownloadController extends Controller
{
    /**
     * Download the given document through an authenticated, permission-checked response.
     */
    public function __invoke(Document $document): StreamedResponse
    {
        $this->authorize('download', $document);

        $disk = Storage::disk('private');

        if (! $disk->exists($document->file_path)) {
            abort(404, 'File dokumentasi tidak ditemukan.');
        }

        return $disk->download($document->file_path, $document->file_name, [
            'Content-Type' => $document->file_mime ?: 'application/octet-stream',
        ]);
    }
}
