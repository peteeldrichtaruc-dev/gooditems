<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('changeRole', $this->route('user'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['role' => ['required', Rule::enum(UserRole::class)]];
    }

    public function messages(): array
    {
        return [
            'role.required' => 'Choose a role.',
            'role.enum' => 'Choose Customer, Moderator or Admin.',
        ];
    }

    public function role(): UserRole
    {
        return UserRole::from($this->validated('role'));
    }
}
