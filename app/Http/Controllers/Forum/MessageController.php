<?php

namespace App\Http\Controllers\Forum;

use App\Http\Controllers\Controller;
use App\Models\Discussion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    /**
     * Store a new reply for the given discussion.
     */
    public function store(Request $request, Discussion $discussion): RedirectResponse
    {
        $this->authorize('reply', $discussion);

        $request->merge([
            'body' => is_string($request->input('body')) ? trim($request->input('body')) : $request->input('body'),
        ]);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ], [
            'body.required' => 'Isi tanggapan wajib diisi.',
            'body.string' => 'Isi tanggapan harus berupa teks.',
            'body.max' => 'Isi tanggapan tidak boleh lebih dari :max karakter.',
        ]);

        $discussion->messages()->create([
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);

        return redirect()
            ->route('forum.show', $discussion)
            ->with('status', 'Balasan berhasil dikirim.');
    }
}
