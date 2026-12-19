<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

/** Signing out other devices needs the password, so someone at an open laptop can't do it. */
class DestroyOtherDevicesRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The route sits behind the auth middleware.
        return true;
    }

    /** @return array<string, array<int, mixed>|string> */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'current_password'],
        ];
    }
}
