<?php

namespace App\Models;

use Database\Factories\AdvisorChatFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * One saved package-advisor chat. It owns a fancy-chat thread (`thread_id`) and
 * belongs to exactly one user: every read and write of the thread checks it.
 */
class AdvisorChat extends Model
{
    /** @use HasFactory<AdvisorChatFactory> */
    use HasFactory;

    protected $fillable = ['user_id', 'thread_id', 'title'];

    protected static function booted(): void
    {
        static::creating(function (self $chat): void {
            if (empty($chat->thread_id)) {
                $chat->thread_id = 'adv_'.Str::lower((string) Str::ulid());
            }
        });
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<AdvisorMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(AdvisorMessage::class);
    }

    /** The chat with this thread id, owned by this user, or null. */
    public static function ownedThread(string $threadId, ?int $userId): ?self
    {
        if ($userId === null) {
            return null;
        }

        return self::query()->where('thread_id', $threadId)->where('user_id', $userId)->first();
    }
}
