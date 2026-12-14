<?php

namespace App\Models;

use App\Support\PhoneHasher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Project Affected Person (PAP). Personal fields are encrypted at rest (AES-256, Laravel encrypter).
 */
class Complainant extends Model
{
    protected $fillable = ['first_name', 'last_name', 'phone', 'national_id', 'gender', 'age_group', 'has_disability', 'is_deaf', 'is_anonymous', 'preferred_language'];

    protected $hidden = ['phone_hash'];

    protected function casts(): array
    {
        return [
            'first_name' => 'encrypted',
            'last_name' => 'encrypted',
            'phone' => 'encrypted',
            'national_id' => 'encrypted',
            'has_disability' => 'boolean',
            'is_deaf' => 'boolean',
            'is_anonymous' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $c) => $c->uuid ??= (string) Str::uuid());
        static::saving(function (self $c) {
            $c->phone_hash = $c->phone ? PhoneHasher::hash($c->phone) : null;
        });
    }

    public function cases(): HasMany
    {
        return $this->hasMany(GrmCase::class);
    }

    public function displayName(): string
    {
        if ($this->is_anonymous) {
            return 'Anonymous';
        }
        $name = trim(($this->first_name ?? '').' '.($this->last_name ?? ''));

        return $name !== '' ? $name : 'Not provided';
    }

    public function maskedPhone(): ?string
    {
        return $this->phone ? Str::mask($this->phone, '*', 3, max(0, strlen($this->phone) - 6)) : null;
    }
}
