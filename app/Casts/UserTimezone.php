<?php

namespace App\Casts;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

class UserTimezone implements CastsAttributes
{
    public const ZONES = [
        'Asia/Jakarta' => 'Asia/Jakarta (WIB, GMT+7)',
        'Asia/Makassar' => 'Asia/Makassar (WITA, GMT+8)',
        'Asia/Jayapura' => 'Asia/Jayapura (WIT, GMT+9)',
    ];

    public static function zone(): string
    {
        $user = auth()->user();
        $s = $user ? json_decode((string) $user->getRawOriginal('settings'), true) : null;
        $tz = is_array($s) ? ($s['timezone'] ?? null) : null;

        return array_key_exists($tz, self::ZONES) ? $tz : 'Asia/Jakarta';
    }

    public function get(Model $model, string $key, mixed $value, array $attributes): ?Carbon
    {
        if ($value === null) {
            return null;
        }

        return Carbon::parse($value, 'UTC')->setTimezone(self::zone());
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        $c = $value instanceof DateTimeInterface
            ? Carbon::instance($value)->utc()
            : Carbon::parse($value, 'UTC');

        return $c->format('Y-m-d H:i:s');
    }
}
