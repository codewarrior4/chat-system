<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_direct_conversation_is_reused_and_only_members_can_authorize_its_channel(): void
    {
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
}
