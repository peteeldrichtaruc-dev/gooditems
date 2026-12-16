<?php

namespace App\Http\Requests\Vendor;

use Illuminate\Foundation\Http\FormRequest;

/** Asking for the item back (how the return works) or declining (why). */
class ProblemNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('respond', $this->route('problem'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['note' => ['required', 'string', 'min:15', 'max:1000']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return $this->routeIs('vendor.problems.return')
            ? [
                'note.required' => 'Tell the shopper how the return works: who picks it up, or where to send it.',
                'note.min' => 'Add a little more, so the shopper knows how to send it back.',
                'note.max' => 'Keep it under 1,000 characters.',
            ]
            : [
                'note.required' => 'Tell the shopper why, in a sentence or two.',
                'note.min' => 'Add a little more, so the shopper understands why.',
                'note.max' => 'Keep it under 1,000 characters.',
            ];
    }
}
