<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An action the assistant proposed; it runs only when its member confirms it (final defense). */
class AiActionProposal extends Model
{
    use HasUuids;

    public const PENDING = 'pending';

    public const CONFIRMED = 'confirmed';

    public const CANCELLED = 'cancelled';

    public const EXPIRED = 'expired';

    public const FAILED = 'failed';

    protected $fillable = ['user_id', 'tool', 'arguments', 'summary', 'details', 'status', 'expires_at', 'decided_at', 'result'];

    protected function casts(): array
    {
        return [
            'arguments' => 'array',
            'details' => 'array',
            'result' => 'array',
            'expires_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Still waiting for an answer, and not expired. */
    public function isOpen(): bool
    {
        return $this->status === self::PENDING && $this->expires_at->isFuture();
    }
}
