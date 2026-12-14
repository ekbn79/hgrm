<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Admin-configurable system settings (SLA, password policy, notifications). */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value', 'description'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = Cache::remember('settings.all', 300, fn () => static::query()->toBase()->pluck('value', 'key')->all());

        return array_key_exists($key, $all) ? json_decode((string) $all[$key], true) : $default;
    }

    public static function put(string $key, mixed $value, ?string $description = null): void
    {
        static::query()->updateOrCreate(['key' => $key], array_filter(['value' => $value, 'description' => $description], fn ($v) => $v !== null));
        Cache::forget('settings.all');
    }
}
