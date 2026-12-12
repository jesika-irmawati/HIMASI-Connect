<?php

namespace App\Http\Controllers;

use App\Http\Requests\Document\StoreDocumentRequest;
use App\Models\Document;
use App\Support\TextSanitizer;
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
            abort(404, __('File dokumentasi tidak ditemukan.'));
        }

        $mimeType = is_string($document->file_mime)
            && in_array($document->file_mime, StoreDocumentRequest::FILE_MIMETYPES, true)
                ? $document->file_mime
                : 'application/octet-stream';

        return $disk->download(
            $document->file_path,
            TextSanitizer::fileName($document->file_name),
            [
                'Content-Type' => $mimeType,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
                'Pragma' => 'no-cache',
            ]
        );
    }
}
