<?php

namespace App\Broadcasting;

use App\Models\Conversation;
use App\Models\User;

class ConversationChannel
{
    public function join(User $user, string $conversationId): bool
    {
        $id = filter_var($conversationId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id !== false && (Conversation::find($id)?->members()->whereKey($user->id)->exists() ?? false);
    }
}
