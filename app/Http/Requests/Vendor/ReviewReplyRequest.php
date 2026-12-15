<?php

namespace App\Http\Requests\Vendor;

use Illuminate\Foundation\Http\FormRequest;

class ReviewReplyRequest extends FormRequest
{
    public const MAX = 1000;

    /** ReviewPolicy::reply is checked in the controller. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['reply' => ['required', 'string', 'min:2', 'max:'.self::MAX]];
    }

    public function messages(): array
    {
        return [
            'reply.required' => 'Write your reply first.',
            'reply.min' => 'Write your reply first.',
            'reply.max' => 'Keep it under '.number_format(self::MAX).' characters.',
        ];
    }
}
