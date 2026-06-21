<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $fillable = ['conversation_id', 'role', 'content', 'tokens_used', 'model', 'metadata'];

    protected $casts = ['metadata' => 'array'];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Last N messages in chronological order for the chat completion API.
     * Avoids the Conversation::messages() default order conflicting with "latest" queries.
     */
    public static function openAiThread(int $conversationId, int $limit = 20): array
    {
        return self::query()
            ->where('conversation_id', $conversationId)
            ->reorder()
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->sortBy('id')
            ->values()
            ->map(function (self $m) {
                $content = (string) ($m->content ?? '');
                if ($content === '') {
                    $content = ' ';
                }
                $role = $m->role;
                if (! in_array($role, ['user', 'assistant', 'system'], true)) {
                    $role = 'user';
                }

                return ['role' => $role, 'content' => $content];
            })
            ->all();
    }
}
