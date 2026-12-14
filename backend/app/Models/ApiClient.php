<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** An external programme MIS (SCTP, UBR, Mthandizi/CSE-PWP, NRIS) allowed to call the interoperability API. */
class ApiClient extends Model
{
    protected $fillable = ['name', 'system', 'programme_id', 'scopes', 'webhook_url', 'webhook_secret', 'is_active'];

    protected $hidden = ['key_hash', 'webhook_secret'];

    protected function casts(): array
    {
        return ['scopes' => 'array', 'is_active' => 'boolean', 'last_used_at' => 'datetime', 'webhook_secret' => 'encrypted'];
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    /** Creates the client and returns the plaintext key once; only a SHA-256 hash is stored. */
    public static function issue(array $attributes): array
    {
        $prefix = Str::lower(Str::random(8));
        $secret = Str::random(40);
        $client = new static($attributes);
        $client->key_prefix = $prefix;
        $client->key_hash = hash('sha256', $secret);
        $client->save();

        return [$client, "hgrm_{$prefix}.{$secret}"];
    }

    public static function findByKey(string $key): ?static
    {
        if (! preg_match('/^hgrm_([a-z0-9]{8})\.(.+)$/', $key, $m)) {
            return null;
        }
        $client = static::query()->where('key_prefix', $m[1])->where('is_active', true)->first();

        return $client && hash_equals($client->key_hash, hash('sha256', $m[2])) ? $client : null;
    }

    public function can(string $scope): bool
    {
        return in_array($scope, $this->scopes ?? [], true) || in_array('*', $this->scopes ?? [], true);
    }
}
