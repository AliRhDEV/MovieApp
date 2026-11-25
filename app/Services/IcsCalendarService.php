<?php

namespace App\Services;

use Carbon\CarbonInterface;

/**
 * Builds RFC 5545 (iCalendar) files for movie nights and upcoming releases (S3-19).
 * Pure builder: array in, string out. No I/O, no Eloquent.
 */
class IcsCalendarService
{
    /** RFC 5545 §3.1 content-line fold limit, in octets. */
    private const FOLD_LIMIT = 75;

    /**
     * @param  array{
     *     uid: string,
     *     dtstamp: CarbonInterface,
     *     all_day?: bool,
     *     dtstart: CarbonInterface,
     *     dtend?: CarbonInterface|null,
     *     summary: string,
     *     location?: string|null,
     *     description?: string|null,
     *     url?: string|null,
     *     organizer_name?: string|null,
     *     organizer_email?: string|null,
     *     sequence?: int,
     *     status?: string,
     *     method?: string,
     * }  $event
     */
    public function build(array $event): string
    {
        $allDay = ! empty($event['all_day']);

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Group5//MovieApplication//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:'.($event['method'] ?? 'PUBLISH'),
            'BEGIN:VEVENT',
            'UID:'.$event['uid'],
            'DTSTAMP:'.$this->utcStamp($event['dtstamp']),
        ];

        if ($allDay) {
            $lines[] = 'DTSTART;VALUE=DATE:'.$event['dtstart']->format('Ymd');
        } else {
            $lines[] = 'DTSTART:'.$this->utcStamp($event['dtstart']);

            if (! empty($event['dtend'])) {
                $lines[] = 'DTEND:'.$this->utcStamp($event['dtend']);
            }
        }

        $lines[] = 'SEQUENCE:'.(int) ($event['sequence'] ?? 0);
        $lines[] = 'STATUS:'.($event['status'] ?? 'CONFIRMED');
        $lines[] = 'SUMMARY:'.$this->escape($event['summary']);

        if (! empty($event['location'])) {
            $lines[] = 'LOCATION:'.$this->escape($event['location']);
        }

        if (! empty($event['description'])) {
            $lines[] = 'DESCRIPTION:'.$this->escape($event['description']);
        }

        if (! empty($event['url'])) {
            $lines[] = 'URL:'.$this->escape($event['url']);
        }

        if (! empty($event['organizer_email'])) {
            $lines[] = 'ORGANIZER;CN='.$this->escape($event['organizer_name'] ?? '').':mailto:'.$event['organizer_email'];
        }

        $lines[] = 'END:VEVENT';
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map(fn (string $line) => $this->fold($line), $lines))."\r\n";
    }

    /** Escape \, ;, , and newlines per RFC 5545 §3.3.11. Order matters: backslashes first. */
    public function escape(string $text): string
    {
        $text = str_replace('\\', '\\\\', $text);
        $text = str_replace([';', ','], ['\;', '\,'], $text);

        return str_replace(["\r\n", "\n", "\r"], '\n', $text);
    }

    /**
     * Fold a content line at 75 octets (RFC 5545 §3.1): CRLF, then a single space,
     * starts each continuation line. Splits on whole UTF-8 characters so multi-byte
     * text (e.g. Arabic) is never cut mid-character.
     */
    public function fold(string $line): string
    {
        if (strlen($line) <= self::FOLD_LIMIT) {
            return $line;
        }

        $segments = [];
        $current = '';
        $currentBytes = 0;
        $limit = self::FOLD_LIMIT;

        foreach (mb_str_split($line) as $char) {
            $charBytes = strlen($char);

            if ($currentBytes + $charBytes > $limit) {
                $segments[] = $current;
                $current = '';
                $currentBytes = 0;
                // Continuation lines start with one space, which counts toward their own limit.
                $limit = self::FOLD_LIMIT - 1;
            }

            $current .= $char;
            $currentBytes += $charBytes;
        }

        if ($current !== '') {
            $segments[] = $current;
        }

        return implode("\r\n ", $segments);
    }

    private function utcStamp(CarbonInterface $moment): string
    {
        return $moment->clone()->utc()->format('Ymd\THis\Z');
    }
}
