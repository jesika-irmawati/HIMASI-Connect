<?php

namespace App\Http\Controllers\Forum;

use App\Http\Controllers\Controller;
use App\Http\Requests\Forum\StoreMessageRequest;
use App\Models\Discussion;
use Illuminate\Http\RedirectResponse;

class MessageController extends Controller
{
    /**
     * Store a new reply for the given discussion.
     */
    public function store(StoreMessageRequest $request, Discussion $discussion): RedirectResponse
    {
        $discussion->messages()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        return redirect()
            ->route('forum.show', $discussion)
            ->with('status', __('Balasan berhasil dikirim.'));
    }
}
