<?php

namespace App\Jobs;

use App\Mail\WeeklyDigestMail;
use App\Models\User;
use App\Services\DigestBuilder;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/** Builds and sends one member's weekly digest (S3-39). */
class SendWeeklyDigest implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    /** Releases the unique lock if a worker dies without finishing. */
    public int $uniqueFor = 3600;

    public function __construct(public int $userId) {}

    public function uniqueId(): string
    {
        return (string) $this->userId;
    }

    public function handle(DigestBuilder $builder): void
    {
        // Checked again here: the member may have unsubscribed or been blocked while the job waited.
        $user = User::query()->dueForDigest()->find($this->userId);

        if ($user === null) {
            return;
        }

        $sections = $builder->build($user);

        if ($builder->isEmpty($sections)) {
            return;
        }

        // Mail::to($user) renders in the member's language (HasLocalePreference).
        Mail::to($user)->send(new WeeklyDigestMail($user, $sections));

        $user->forceFill(['digest_sent_at' => now()])->save();
    }
}
