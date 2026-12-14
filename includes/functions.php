<?php

declare(strict_types=1);

/**
 * Template helpers shared by all pages.
 *
 * All helpers are prefixed with `cm_` to keep the global namespace clean.
 * No mbstring dependency: the environment where this prototype is verified
 * ships a minimal PHP build, so UTF-8 safe operations use PCRE (`/u`) only.
 */

/**
 * Escape a value for HTML output.
 */
function cm_e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Allow only relative paths/anchors and explicit safe schemes in href values.
 *
 * Defence-in-depth for links coming from data (mock arrays, and later a CMS/API):
 * `cm_e()` escapes quotes and angle brackets but does not neutralise dangerous
 * schemes such as `javascript:` or `data:`. Anything outside the allow-list is
 * replaced with `$fallback`.
 *
 * Allowed:
 *   • in-page anchors and root-relative or query-only paths: `#top`, `/news`,
 *     `?q=…`;
 *   • scheme-less relative paths used across the prototype: `conferences.php`,
 *     `about.php#rules`, `magazines.php?…` — provided no scheme precedes the
 *     first `/`, `?` or `#`;
 *   • absolute URLs with an explicit safe scheme: `https://`, `http://`,
 *     `mailto:`, `tel:`.
 * Everything else (javascript:, data:, vbscript:, protocol-relative `//host`,
 * control characters) falls back to `$fallback`.
 */
function cm_safe_href(?string $href, string $fallback = '#'): string
{
    $href = trim((string) $href);

    if ($href === '') {
        return $fallback;
    }

    // Control characters could break out of the attribute or split the URL.
    if (preg_match('/[\x00-\x1F\x7F]/', $href) === 1) {
        return $fallback;
    }

    // Protocol-relative URLs ("//host/path", "/\host/path") are not local paths.
    if (str_starts_with($href, '//') || str_starts_with($href, '/\\')) {
        return $fallback;
    }

    // In-page anchors, root-relative and query-only references.
    if ($href[0] === '/' || $href[0] === '#' || $href[0] === '?') {
        return $href;
    }

    // Explicit safe schemes.
    if (preg_match('/^(https?:\/\/|mailto:|tel:)/i', $href) === 1) {
        return $href;
    }

    // Scheme-less relative path ("conferences.php", "about.php#rules").
    // A colon before the first "/", "?" or "#" would mean a scheme
    // (javascript:, data:, vbscript: …) and is rejected.
    $schemePart = substr($href, 0, strcspn($href, '/?#'));

    if (strpos($schemePart, ':') === false) {
        return $href;
    }

    return $fallback;
}

/**
 * Format an integer with a non-breaking-space thousands separator (ru_RU).
 */
function cm_format_number(int|float $number, int $decimals = 0): string
{
    return number_format($number, $decimals, ',', "\u{00A0}");
}

/**
 * Russian pluralization: cm_plural_ru(5, 'врач', 'врача', 'врачей').
 */
function cm_plural_ru(int $count, string $one, string $few, string $many): string
{
    $mod100 = abs($count) % 100;
    $mod10 = $mod100 % 10;

    if ($mod100 >= 11 && $mod100 <= 14) {
        return $many;
    }

    if ($mod10 === 1) {
        return $one;
    }

    if ($mod10 >= 2 && $mod10 <= 4) {
        return $few;
    }

    return $many;
}

/**
 * Format an ISO date/time in Russian.
 *
 * Formats: long, long_time, short, short_time, time, weekday, iso.
 */
function cm_format_date(?string $iso, string $format = 'long'): string
{
    if ($iso === null || $iso === '') {
        return '';
    }

    try {
        $date = (new DateTimeImmutable($iso))->setTimezone(new DateTimeZone('Europe/Moscow'));
    } catch (Throwable) {
        return '';
    }

    $months = [
        1 => 'января',
        2 => 'февраля',
        3 => 'марта',
        4 => 'апреля',
        5 => 'мая',
        6 => 'июня',
        7 => 'июля',
        8 => 'августа',
        9 => 'сентября',
        10 => 'октября',
        11 => 'ноября',
        12 => 'декабря',
    ];

    $weekdays = [
        1 => 'понедельник',
        2 => 'вторник',
        3 => 'среда',
        4 => 'четверг',
        5 => 'пятница',
        6 => 'суббота',
        7 => 'воскресенье',
    ];

    $day = $date->format('j');
    $month = $months[(int) $date->format('n')];
    $year = $date->format('Y');
    $time = $date->format('H:i');
    $weekday = $weekdays[(int) $date->format('N')];

    return match ($format) {
        'long' => "{$day} {$month} {$year}",
        'long_time' => "{$day} {$month} {$year}, {$time}",
        'short' => $date->format('d.m.Y'),
        'short_time' => $date->format('d.m.Y, H:i'),
        'time' => $time,
        'weekday' => "{$weekday}, {$day} {$month}",
        'iso' => $date->format('Y-m-d'),
        default => "{$day} {$month} {$year}",
    };
}

/**
 * Split an ISO date into presentation-ready parts (used by date blocks).
 *
 * @return array{day: string, month: string, month_short: string, year: string, time: string, weekday: string}
 */
function cm_date_parts(?string $iso): array
{
    $fallback = [
        'day' => '',
        'month' => '',
        'month_short' => '',
        'year' => '',
        'time' => '',
        'weekday' => '',
    ];

    if ($iso === null || $iso === '') {
        return $fallback;
    }

    try {
        $date = (new DateTimeImmutable($iso))->setTimezone(new DateTimeZone('Europe/Moscow'));
    } catch (Throwable) {
        return $fallback;
    }

    $months = [
        1 => ['января', 'янв.'],
        2 => ['февраля', 'февр.'],
        3 => ['марта', 'мар.'],
        4 => ['апреля', 'апр.'],
        5 => ['мая', 'мая'],
        6 => ['июня', 'июня'],
        7 => ['июля', 'июля'],
        8 => ['августа', 'авг.'],
        9 => ['сентября', 'сент.'],
        10 => ['октября', 'окт.'],
        11 => ['ноября', 'нояб.'],
        12 => ['декабря', 'дек.'],
    ];

    $weekdays = [
        1 => 'понедельник',
        2 => 'вторник',
        3 => 'среда',
        4 => 'четверг',
        5 => 'пятница',
        6 => 'суббота',
        7 => 'воскресенье',
    ];

    $monthIndex = (int) $date->format('n');

    return [
        'day' => $date->format('j'),
        'month' => $months[$monthIndex][0],
        'month_short' => $months[$monthIndex][1],
        'year' => $date->format('Y'),
        'time' => $date->format('H:i'),
        'weekday' => $weekdays[(int) $date->format('N')],
    ];
}

/**
 * Human label for an event type.
 */
function cm_event_type_label(string $type): string
{
    return match ($type) {
        'conference' => 'Конференция',
        'lecture' => 'Лекция',
        default => 'Вебинар',
    };
}

/**
 * Shorten plain text to a character budget without breaking words.
 */
function cm_excerpt(string $text, int $limit = 160): string
{
    $normalized = trim((string) preg_replace('/\s+/u', ' ', $text));

    if ($normalized === '') {
        return '';
    }

    if (preg_match('/^.{0,' . $limit . '}(?=\s|$)/us', $normalized, $matches) !== 1) {
        return $normalized;
    }

    $excerpt = rtrim($matches[0], " \t\n\r\0\x0B.,;:—–-");

    if ($excerpt === $normalized) {
        return $normalized;
    }

    return $excerpt . '…';
}

/**
 * Human-readable identifier of a journal: ISSN (print, optionally online),
 * mass-media registration certificate, or an honest fallback when neither is
 * publicly confirmed yet.
 *
 * @param array<string, mixed> $journal
 */
function cm_journal_issn_label(array $journal, bool $withOnline = true): string
{
    $issn = trim((string) ($journal['issn'] ?? ''));
    $issnOnline = trim((string) ($journal['issn_online'] ?? ''));

    if ($issn !== '') {
        $label = 'ISSN ' . $issn;

        if ($withOnline && $issnOnline !== '') {
            $label .= ' · online ' . $issnOnline;
        }

        return $label;
    }

    $registration = trim((string) ($journal['registration'] ?? ''));

    if ($registration !== '') {
        return 'Свидетельство СМИ ' . $registration;
    }

    return 'ISSN уточняется';
}

/**
 * Index a list of specializations by slug for quick lookups in templates.
 *
 * @param array<int, array<string, mixed>> $specializations
 * @return array<string, array<string, mixed>>
 */
function cm_specializations_index(array $specializations): array
{
    $index = [];

    foreach ($specializations as $specialization) {
        if (isset($specialization['slug'])) {
            $index[(string) $specialization['slug']] = $specialization;
        }
    }

    return $index;
}
