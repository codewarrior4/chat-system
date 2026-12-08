<?php

namespace Tests\Feature;

use App\Events\ConversationCreated;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ConversationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_direct_conversation_is_reused_and_only_members_can_authorize_its_channel(): void
    {
        Event::fake([ConversationCreated::class]);

        [$alice, $bob, $outsider] = User::factory()->count(3)->create()->all();
        $aliceHeaders = ['Authorization' => 'Bearer '.$alice->createToken('test')->plainTextToken];
        $bobHeaders = ['Authorization' => 'Bearer '.$bob->createToken('test')->plainTextToken];
        $outsiderHeaders = ['Authorization' => 'Bearer '.$outsider->createToken('test')->plainTextToken];

        $id = $this->postJson('/api/conversations', [
            'type' => 'direct', 'member_ids' => [$bob->id],
        ], $aliceHeaders)->assertCreated()->json('id');

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/conversations', [
            'type' => 'direct', 'member_ids' => [$alice->id],
        ], $bobHeaders)->assertOk()->assertJsonPath('id', $id);

        Event::assertDispatchedTimes(ConversationCreated::class, 1);
        Event::assertDispatched(ConversationCreated::class, function (ConversationCreated $event) use ($id, $alice, $bob): bool {
            return $event->broadcastWith() === ['conversation_id' => $id]
                && array_column($event->broadcastOn(), 'name') === ['private-users.'.$alice->id, 'private-users.'.$bob->id];
        });

        $subscription = ['socket_id' => '123.456', 'channel_name' => 'private-conversations.'.$id];

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/broadcasting/auth', $subscription, $bobHeaders)
            ->assertOk()
            ->assertJsonStructure(['auth']);

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/broadcasting/auth', $subscription, $outsiderHeaders)->assertForbidden();
        $this->getJson('/api/conversations', $outsiderHeaders)->assertJsonCount(0, 'data');

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/broadcasting/auth', $subscription)->assertUnauthorized();
    }

    public function test_a_user_can_only_authorize_their_own_account_channel(): void
    {
        [$owner, $outsider] = User::factory()->count(2)->create()->all();

        $subscription = ['socket_id' => '123.456', 'channel_name' => 'private-users.'.$owner->id];
        $ownerHeaders = ['Authorization' => 'Bearer '.$owner->createToken('test')->plainTextToken];
        $outsiderHeaders = ['Authorization' => 'Bearer '.$outsider->createToken('test')->plainTextToken];

        $this->postJson('/api/broadcasting/auth', $subscription, $ownerHeaders)
            ->assertOk()
            ->assertJsonStructure(['auth']);

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/broadcasting/auth', $subscription, $outsiderHeaders)->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/broadcasting/auth', $subscription)->assertUnauthorized();
    }
}
