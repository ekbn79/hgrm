<?php

namespace App\Models;

use App\Enums\ActionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaseAction extends Model
{
    protected $fillable = ['grm_case_id', 'user_id', 'type', 'description', 'action_date', 'from_status', 'to_status', 'meta', 'client_uuid'];

    protected function casts(): array
    {
        return ['type' => ActionType::class, 'action_date' => 'date', 'meta' => 'array'];
    }

    public function grmCase(): BelongsTo
    {
        return $this->belongsTo(GrmCase::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
