<?php

namespace App\Enums;

enum CategoryType: string
{
    case RENTAL = 'レンタル商品';

    /**
     * Get the string representation of the enum.
     */
    public function toString(): string
    {
        return $this->value;
    }

    /**
     * Return all enum values as array [key => value].
     */
    public static function toArray(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->name] = $case->value;
        }

        return $out;
    }

    /**
     * Return only values as simple list.
     */
    public static function values(): array
    {
        return array_map(fn ($c) => $c->value, self::cases());
    }
}
