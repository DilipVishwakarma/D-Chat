<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoiceCallIceCandidate extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'voice_call_id',
        'sender_id',
        'candidate',
        'created_at',
    ];

    protected $casts = [
        'candidate' => 'array',
        'created_at' => 'datetime',
    ];

    public function call(): BelongsTo
    {
        return $this->belongsTo(VoiceCall::class, 'voice_call_id');
    }
}
