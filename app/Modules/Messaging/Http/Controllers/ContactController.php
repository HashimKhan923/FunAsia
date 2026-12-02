<?php

namespace App\Modules\Messaging\Http\Controllers;

use App\Models\User;
use App\Modules\Messaging\Actions\Chat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContactController
{
    /** "Message seller" from an ad page: open the chat with an optional first message. */
    public function store(Request $request, int $listing, Chat $chat): RedirectResponse
    {
        $data = $request->validate([
            'message' => ['nullable', 'string', 'max:'.Chat::MAX_LENGTH],
        ]);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $conversation = $chat->start($listing, $user, $data['message'] ?? null);

        return redirect()->route('inbox', ['conversation' => $conversation->id]);
    }
}
