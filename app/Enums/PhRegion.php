<?php

namespace App\Enums;

/**
 * The Philippines' 18 administrative regions, for delivery addresses. Stored
 * by code; the label is what shoppers pick from. Province, city and barangay
 * stay free text until we add the PSGC location list.
 */
enum PhRegion: string
{
    case Ncr = 'NCR';
    case Car = 'CAR';
    case I = 'I';
    case Ii = 'II';
    case Iii = 'III';
    case IvA = 'IV-A';
    case Mimaropa = 'MIMAROPA';
    case V = 'V';
    case Vi = 'VI';
    case Nir = 'NIR';
    case Vii = 'VII';
    case Viii = 'VIII';
    case Ix = 'IX';
    case X = 'X';
    case Xi = 'XI';
    case Xii = 'XII';
    case Xiii = 'XIII';
    case Barmm = 'BARMM';

    public function label(): string
    {
        return match ($this) {
            self::Ncr => 'NCR (Metro Manila)',
            self::Car => 'CAR (Cordillera)',
            self::I => 'Region I (Ilocos)',
            self::Ii => 'Region II (Cagayan Valley)',
            self::Iii => 'Region III (Central Luzon)',
            self::IvA => 'Region IV-A (CALABARZON)',
            self::Mimaropa => 'MIMAROPA',
            self::V => 'Region V (Bicol)',
            self::Vi => 'Region VI (Western Visayas)',
            self::Nir => 'NIR (Negros Island)',
            self::Vii => 'Region VII (Central Visayas)',
            self::Viii => 'Region VIII (Eastern Visayas)',
            self::Ix => 'Region IX (Zamboanga Peninsula)',
            self::X => 'Region X (Northern Mindanao)',
            self::Xi => 'Region XI (Davao)',
            self::Xii => 'Region XII (SOCCSKSARGEN)',
            self::Xiii => 'Region XIII (Caraga)',
            self::Barmm => 'BARMM',
        };
    }

    /** @return list<array{value: string, label: string}> in the usual north-to-south order */
    public static function options(): array
    {
        return array_map(fn (self $r) => ['value' => $r->value, 'label' => $r->label()], self::cases());
    }
}
