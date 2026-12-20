<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

/** Turning two-factor off needs the password and a current code. */
class DisableTwoFactorRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The route sits behind the auth middleware.
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'current_password'],
            'code' => ['required', 'string', 'max:32'],
        ];
    }
}
