<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreConversationRequest extends FormRequest
{
    public function rules(): array
    {
        $actor = $this->user()->id;

        return [
            'type' => ['required', Rule::in(['direct', 'group'])],
            'title' => ['exclude_unless:type,group', 'required', 'string', 'max:100'],
            'member_ids' => [
                'required', 'array', 'list',
                $this->input('type') === 'direct' ? 'size:1' : 'between:2,49',
            ],
            'member_ids.*' => ['required', 'integer', 'distinct', Rule::notIn([$actor]), Rule::exists('users', 'id')],
        ];
    }
}
