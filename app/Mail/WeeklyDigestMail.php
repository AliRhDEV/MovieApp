<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/** The weekly digest email (S3-39). Sent from the SendWeeklyDigest job. */
class WeeklyDigestMail extends Mailable
{
    use Queueable, SerializesModels;

    /** resources/views/vendor/mail/html/themes/digest.css: the default theme with the app's accent colour. */
    public $theme = 'digest';

    public string $unsubscribeUrl;

    public function __construct(public User $user, public array $sections)
    {
        // No expiry: the link in an old email must keep working (FR-4).
        $this->unsubscribeUrl = URL::signedRoute('digest.unsubscribe', ['user' => $user->id]);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Your week at :app', ['app' => config('app.name')]));
    }

    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<'.$this->unsubscribeUrl.'>']);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.weekly-digest');
    }

    /**
     * Text written by members (names, titles, review bodies) shown as plain text:
     * HTML is escaped and Markdown characters cannot create links or formatting.
     */
    public static function plain(?string $text): string
    {
        $text = e(trim((string) preg_replace('/\s+/u', ' ', (string) $text)), false);

        return strtr($text, [
            '\\' => '&#92;', '`' => '&#96;', '*' => '&#42;', '_' => '&#95;',
            '[' => '&#91;', ']' => '&#93;', '|' => '&#124;', '~' => '&#126;',
        ]);
    }
}
