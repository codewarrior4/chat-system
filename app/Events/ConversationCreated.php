<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class ConversationCreated implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    /** @param list<int> $memberIds */
    public function __construct(private int $conversationId, private array $memberIds) {}

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        return array_map(fn (int $memberId) => new PrivateChannel('users.'.$memberId), $this->memberIds);
    }

    public function broadcastAs(): string
    {
        return 'conversation.created';
    }

    public function broadcastWith(): array
    {
        return ['conversation_id' => $this->conversationId];
    }
}
