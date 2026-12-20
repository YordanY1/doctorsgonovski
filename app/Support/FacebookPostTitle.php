<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Facebook posts have no title, so the first meaningful line becomes one:
 * emojis, hashtags and salutations ("Здравейте!") are dropped, a too short
 * heading ("НОВИНИ!") is joined with the next line, and a long line is cut
 * where it reads as a whole: after its first sentence, before a dash
 * ("… в EACVI 2026 – конгреса на …") or before a comma. Only when none of
 * these fits is it cut at a word boundary with "…".
 */
class FacebookPostTitle
{
    public const MAX_LENGTH = 110;

    /**
     * Where a long line may end, tried in order: after a sentence, before a dash
     * between words, before a comma or colon. The first number is the shortest
     * part each may leave; %d is MAX_LENGTH.
     *
     * @var list<string>
     */
    private const BREAKS = [
        '/^(.{30,%d}?[.!?…])(?=\s|$)/u',
        '/^(.{25,%d}?)(?=\s[–—-]\s)/u',
        '/^(.{40,%d}?)(?=[,:;]\s)/u',
    ];

    public static function fromMessage(string $message, Carbon $postedAt, bool $isGreeting = false): string
    {
        $lines = Str::of($message)
            ->explode("\n")
            ->map(fn (string $line): string => self::withoutSalutation(self::withoutDecorations($line)))
            ->filter(fn (string $line): bool => mb_strlen($line) >= 3)
            ->values();

        if ($lines->isEmpty()) {
            return 'Новина от '.$postedAt->format('d.m.Y');
        }

        $firstLine = $lines[0];

        if (! $isGreeting && mb_strlen($firstLine) < 20 && $lines->has(1)) {
            $firstLine .= (preg_match('/[.!?:]$/u', $firstLine) ? ' ' : ': ').$lines[1];
        }

        return (string) preg_replace('/[\s.,:;\-–—]+$/u', '', self::shortened($firstLine));
    }

    /**
     * Imported posts keep their text as the HTML built from it (paragraphs and
     * <br>), which is turned back into lines first.
     */
    public static function fromContent(string $html, Carbon $postedAt): string
    {
        $text = (string) preg_replace(['~<br\s*/?>~i', '~</p>~i'], ["\n", "\n\n"], $html);

        return self::fromMessage(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $postedAt);
    }

    private static function shortened(string $line): string
    {
        if (mb_strlen($line) <= self::MAX_LENGTH) {
            return $line;
        }

        foreach (self::BREAKS as $break) {
            if (preg_match(sprintf($break, self::MAX_LENGTH), $line, $part) === 1) {
                return $part[1];
            }
        }

        return Str::limit($line, self::MAX_LENGTH - 10, '…', preserveWords: true);
    }

    /**
     * "Скъпи приятели, пациенти и колеги," on its own line is dropped; in a longer
     * line only the greeting up to the first "!" ("Здравейте, приятели и
     * последователи! Днес…") or the bare "Здравейте," is removed.
     */
    private static function withoutSalutation(string $line): string
    {
        $salutation = '(?:здравейте|здравей|скъпи|драги|уважаеми)';

        if (preg_match('/^'.$salutation.'(?![\p{L}])/iu', $line) !== 1) {
            return $line;
        }

        if (mb_strlen($line) <= 45 && ! str_ends_with($line, '?')) {
            return '';
        }

        $line = (string) preg_replace('/^'.$salutation.'[^!.?]{0,40}!\s*/iu', '', $line, 1, $removed);

        if ($removed === 0) {
            $line = (string) preg_replace('/^'.$salutation.'\s*,\s*/iu', '', $line);
        }

        return Str::ucfirst(trim($line));
    }

    /**
     * Multibyte-safe on purpose: PHP's trim() works on bytes and would cut
     * Cyrillic letters that share a trailing byte with "–" or "•".
     */
    private static function withoutDecorations(string $line): string
    {
        $line = preg_replace('/#[\p{L}\p{N}_]+/u', '', $line);
        $line = preg_replace('/[\p{So}\p{Sk}\p{Cs}\p{Co}\x{FE0F}\x{200D}\x{20E3}]/u', '', (string) $line);
        $line = preg_replace('/^[\s\-–—•*|]+|[\s\-–—•*|]+$/u', '', (string) $line);

        return Str::squish((string) $line);
    }
}
