<?php

use App\Broadcasting\ConversationChannel;
use App\Broadcasting\UserChannel;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('conversations.{conversationId}', ConversationChannel::class);
Broadcast::channel('users.{userId}', UserChannel::class);
