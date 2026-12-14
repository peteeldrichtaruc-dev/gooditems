<?php

namespace App\Models;

use App\Enums\ModerationAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A staff decision. Written only through ModerationLog::record(), never updated.
 */
class ModerationLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'action' => ModerationAction::class,
            'created_at' => 'datetime',
        ];
    }

    public static function record(User $actor, ModerationAction $action, Model $subject, ?string $reason = null): self
    {
        $log = new self;
        $log->actor()->associate($actor);
        $log->action = $action;
        $log->subject()->associate($subject);
        $log->reason = $reason;
        $log->save();

        return $log;
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /** @return MorphTo<Model, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
