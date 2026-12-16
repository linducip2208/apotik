<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CmsSetting extends Model
{
    protected $fillable = ['key', 'value', 'section'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = static::where('key', $key)->value('value');

        return $value !== null && $value !== '' ? $value : $default;
    }

    public static function put(string $key, mixed $value, string $section = 'landing'): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value === null ? '' : (string) $value, 'section' => $section]
        );
    }

    /** @return array<string, string> */
    public static function allKeyed(): array
    {
        return static::query()->pluck('value', 'key')->map(fn ($v) => (string) ($v ?? ''))->all();
    }
}
