<?php

namespace App\Http\Controllers;

use App\Events\ConversationCreated;
use App\Http\Requests\StoreConversationRequest;
use App\Models\Conversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConversationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(Conversation::query()
            ->whereHas('members', fn ($query) => $query->whereKey($request->user()->id))
            ->latest('id')
            ->cursorPaginate(20));
    }

    public function store(StoreConversationRequest $request): JsonResponse
    {
        $actor = $request->user()->id;
        $data = $request->validated();

        $members = array_map('intval', [...$data['member_ids'], $actor]);
        sort($members, SORT_NUMERIC);

        $conversation = DB::transaction(function () use ($data, $members): Conversation {
            $conversation = $data['type'] === 'direct'
                ? Conversation::firstOrCreate(['direct_key' => implode(':', $members)])
                : Conversation::create(['title' => $data['title']]);

            if ($conversation->wasRecentlyCreated) {
                $conversation->members()->attach($members);
            }

            return $conversation->refresh();
        }, attempts: 3);

        if ($conversation->wasRecentlyCreated) {
            event(new ConversationCreated($conversation->id, $members));
        }

        return response()->json($conversation, $conversation->wasRecentlyCreated ? 201 : 200);
    }
}
