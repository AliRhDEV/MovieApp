<?php

namespace Tests\Unit;

use App\Services\IcsCalendarService;
use Carbon\Carbon;
use Tests\TestCase;

/** S3-19: escaping, folding (including multi-byte text), CRLF, all-day vs timed, cancel. */
class IcsCalendarServiceTest extends TestCase
{
    private function service(): IcsCalendarService
    {
        return app(IcsCalendarService::class);
    }

    public function test_escape_handles_backslash_semicolon_comma_and_newlines(): void
    {
        $service = $this->service();

        $this->assertSame('Hamra\\, Beirut\\; floor 2', $service->escape('Hamra, Beirut; floor 2'));
        $this->assertSame('Bring snacks\\nhttps://example.test', $service->escape("Bring snacks\nhttps://example.test"));
        $this->assertSame('back\\\\slash', $service->escape('back\\slash'));
    }

    public function test_fold_leaves_a_short_line_untouched(): void
    {
        $line = 'SUMMARY:Friday Sci-Fi Night';

        $this->assertSame($line, $this->service()->fold($line));
    }

    public function test_fold_wraps_a_long_line_at_75_octets_with_crlf_and_a_leading_space(): void
    {
        $line = 'SUMMARY:'.str_repeat('a', 100);

        $folded = $this->service()->fold($line);
        $parts = explode("\r\n", $folded);

        $this->assertGreaterThan(1, count($parts));
        $this->assertLessThanOrEqual(75, strlen($parts[0]));

        foreach (array_slice($parts, 1) as $continuation) {
            $this->assertStringStartsWith(' ', $continuation);
            $this->assertLessThanOrEqual(75, strlen($continuation));
        }

        // Unfolding (removing CRLF + the single leading space) must reproduce the original line.
        $this->assertSame($line, str_replace("\r\n ", '', $folded));
    }

    public function test_fold_never_splits_a_multibyte_character(): void
    {
        $arabic = str_repeat('مرحبا بالعالم ', 10);
        $line = 'DESCRIPTION:'.$arabic;

        $folded = $this->service()->fold($line);

        $this->assertTrue(mb_check_encoding($folded, 'UTF-8'));
        $this->assertSame($line, str_replace("\r\n ", '', $folded));

        foreach (explode("\r\n", $folded) as $part) {
            $this->assertLessThanOrEqual(75, strlen($part));
        }
    }

    public function test_build_produces_a_crlf_timed_event(): void
    {
        $ics = $this->service()->build([
            'uid' => 'movienight-12@movieapp.test',
            'dtstamp' => Carbon::parse('2026-11-16 09:00:00', 'UTC'),
            'dtstart' => Carbon::parse('2026-11-20 18:30:00', 'UTC'),
            'dtend' => Carbon::parse('2026-11-20 21:49:00', 'UTC'),
            'summary' => 'Friday Sci-Fi Night — Interstellar',
            'location' => "Demo User 01's place, Hamra",
            'description' => "Bring snacks\nhttps://example.test/movie-nights/12",
            'url' => 'https://example.test/movie-nights/12',
            'organizer_name' => 'Demo User 01',
            'organizer_email' => 'noreply@example.test',
            'sequence' => 1,
            'status' => 'CONFIRMED',
        ]);

        $this->assertStringContainsString("BEGIN:VCALENDAR\r\n", $ics);
        $this->assertStringContainsString("UID:movienight-12@movieapp.test\r\n", $ics);
        $this->assertStringContainsString("DTSTAMP:20261116T090000Z\r\n", $ics);
        $this->assertStringContainsString("DTSTART:20261120T183000Z\r\n", $ics);
        $this->assertStringContainsString("DTEND:20261120T214900Z\r\n", $ics);
        $this->assertStringContainsString("SEQUENCE:1\r\n", $ics);
        $this->assertStringContainsString("STATUS:CONFIRMED\r\n", $ics);
        $this->assertStringContainsString("LOCATION:Demo User 01's place\\, Hamra\r\n", $ics);
        $this->assertStringContainsString("DESCRIPTION:Bring snacks\\nhttps://example.test/movie-nights/12\r\n", $ics);
        $this->assertStringContainsString("ORGANIZER;CN=Demo User 01:mailto:noreply@example.test\r\n", $ics);
        $this->assertStringEndsWith("END:VCALENDAR\r\n", $ics);

        // Every line ending is CRLF; no bare LF.
        $this->assertSame(0, preg_match('/(?<!\r)\n/', $ics));
    }

    public function test_build_produces_an_all_day_event_with_no_dtend(): void
    {
        $ics = $this->service()->build([
            'uid' => 'release-27205@movieapp.test',
            'dtstamp' => Carbon::parse('2026-11-16 09:00:00', 'UTC'),
            'all_day' => true,
            'dtstart' => Carbon::parse('2027-07-16'),
            'summary' => 'Inception releases in cinemas',
            'sequence' => 0,
            'status' => 'CONFIRMED',
        ]);

        $this->assertStringContainsString("DTSTART;VALUE=DATE:20270716\r\n", $ics);
        $this->assertStringNotContainsString('DTEND', $ics);
    }

    public function test_build_marks_a_cancelled_night_for_removal(): void
    {
        $ics = $this->service()->build([
            'uid' => 'movienight-12@movieapp.test',
            'dtstamp' => Carbon::parse('2026-11-18 09:00:00', 'UTC'),
            'dtstart' => Carbon::parse('2026-11-20 18:30:00', 'UTC'),
            'dtend' => Carbon::parse('2026-11-20 21:30:00', 'UTC'),
            'summary' => 'Friday Sci-Fi Night',
            'sequence' => 1,
            'status' => 'CANCELLED',
            'method' => 'CANCEL',
        ]);

        $this->assertStringContainsString("METHOD:CANCEL\r\n", $ics);
        $this->assertStringContainsString("STATUS:CANCELLED\r\n", $ics);
    }
}
