<?php

namespace App\Broadcasting;

use App\Models\Conversation;
use App\Models\User;

class ConversationChannel
{
    public function join(User $user, string $conversationId): bool
    {
        $id = filter_var($conversationId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        $conversation = $id === false ? null : Conversation::find($id);

        return $conversation !== null && $user->can('view', $conversation);
    }
}
