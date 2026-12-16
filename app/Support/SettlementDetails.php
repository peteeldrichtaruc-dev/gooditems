<?php

namespace App\Support;

use App\Models\Address;
use App\Models\Setting;

/**
 * Where stores send what they owe Gooditems: a GCash number and a bank account,
 * set by admins in Settings. Either may be left empty.
 */
class SettlementDetails
{
    public const KEYS = [
        'gcash_number' => 'settle_gcash_number',
        'gcash_name' => 'settle_gcash_name',
        'bank_name' => 'settle_bank_name',
        'bank_account_name' => 'settle_bank_account_name',
        'bank_account_number' => 'settle_bank_account_number',
    ];

    /** @return array{gcash_number: string, gcash_name: string, bank_name: string, bank_account_name: string, bank_account_number: string} */
    public static function all(): array
    {
        $values = Setting::query()->whereIn('key', array_values(self::KEYS))->pluck('value', 'key');

        /** @var array{gcash_number: string, gcash_name: string, bank_name: string, bank_account_name: string, bank_account_number: string} */
        return array_map(fn (string $key) => (string) ($values[$key] ?? ''), self::KEYS);
    }

    /**
     * What a seller sees: only the ways that are set, numbers spaced for reading.
     *
     * @return array{gcash: array{number: string, name: string}|null, bank: array{bank: string, name: string, number: string}|null}
     */
    public static function forSellers(): array
    {
        $d = self::all();

        return [
            'gcash' => $d['gcash_number'] !== ''
                ? ['number' => Address::formatPhone($d['gcash_number']), 'name' => $d['gcash_name']]
                : null,
            'bank' => $d['bank_account_number'] !== ''
                ? ['bank' => $d['bank_name'], 'name' => $d['bank_account_name'], 'number' => trim(chunk_split($d['bank_account_number'], 4, ' '))]
                : null,
        ];
    }

    /** @param array<string, string|null> $details */
    public static function put(array $details): ?Setting
    {
        $last = null;
        foreach (self::KEYS as $field => $key) {
            $last = Setting::put($key, ($details[$field] ?? '') === '' ? null : $details[$field]);
        }

        return $last;
    }
}
