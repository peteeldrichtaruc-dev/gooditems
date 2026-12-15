<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A platform setting an admin can change: commission rate, and more in chunk 10. */
class Setting extends Model
{
    public const COMMISSION_BPS = 'commission_bps';

    protected $fillable = ['key', 'value'];

    public static function value(string $key, ?string $default = null): ?string
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    public static function put(string $key, ?string $value): self
    {
        return static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
