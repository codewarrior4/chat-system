<?php

namespace Tests\Feature;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_saved_message_is_broadcast_and_available_to_conversation_members(): void
    {
        Event::fake([MessageSent::class]);
        [$sender, $recipient] = User::factory()->count(2)->create()->all();
        $conversation = Conversation::create(['title' => 'Test chat']);
        $conversation->members()->attach([$sender->id, $recipient->id]);
        $path = "/api/conversations/{$conversation->id}/messages";

        Sanctum::actingAs($sender);
        $message = $this->postJson($path, ['body' => 'Hello'])
            ->assertCreated()
            ->assertJsonPath('data.sender_id', $sender->id)
            ->assertJsonPath('data.body', 'Hello')
            ->json('data');

        Event::assertDispatchedTimes(MessageSent::class, 1);
        Event::assertDispatched(MessageSent::class, fn (MessageSent $event): bool => $event->broadcastOn()->name === 'private-conversations.'.$conversation->id
            && $event->broadcastAs() === 'message.sent'
            && $event->broadcastWith() === $message);

        Sanctum::actingAs($recipient);
        $this->getJson($path)->assertOk()->assertJsonPath('data.0', $message);
    }

    public function test_an_outsider_cannot_read_or_send_messages(): void
    {
        Event::fake([MessageSent::class]);
        $conversation = Conversation::create(['title' => 'Private chat']);
        $conversation->members()->attach(User::factory()->create()->id);
        $path = "/api/conversations/{$conversation->id}/messages";

        Sanctum::actingAs(User::factory()->create());
        $this->getJson($path)->assertForbidden();
        $this->postJson($path, ['body' => 'Outside the chat'])->assertForbidden();

        $this->assertDatabaseCount('messages', 0);
        Event::assertNotDispatched(MessageSent::class);
    }
}
