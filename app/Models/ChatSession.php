<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'model',
        'ai_persona_id',
        'system_prompt',
        'temperature',
        'top_p',
        'num_ctx',
        'max_tokens',
    ];

    protected function casts(): array
    {
        return [
            'ai_persona_id' => 'integer',
            'temperature' => 'float',
            'top_p' => 'float',
            'num_ctx' => 'integer',
            'max_tokens' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(AiPersona::class, 'ai_persona_id');
    }
}
