<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One message a user sent to the package advisor (a retry counts too). The
 * per-day and per-chat limits count these rows; the text lives in the thread.
 */
class AdvisorMessage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'advisor_chat_id'];

    /** @return BelongsTo<AdvisorChat, $this> */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(AdvisorChat::class, 'advisor_chat_id');
    }
}
