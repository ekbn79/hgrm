<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaseAttachment extends Model
{
    protected $fillable = ['grm_case_id', 'uploaded_by', 'disk', 'path', 'original_name', 'mime', 'size'];

    public function grmCase(): BelongsTo
    {
        return $this->belongsTo(GrmCase::class);
    }
}
