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

/**
 * Format a duration/timestamp in seconds as m:ss (e.g. 18 → «0:18», 60 → «1:00»).
 */
function cm_format_timecode(int $seconds): string
{
    $seconds = max(0, $seconds);

    return sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
}

/**
 * Two-letter monogram from a Russian full name without mbstring.
 * «Лебедева Ольга Сергеевна» → «ЛО».
 */
function cm_initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $map = [
        'а' => 'А', 'б' => 'Б', 'в' => 'В', 'г' => 'Г', 'д' => 'Д', 'е' => 'Е', 'ё' => 'Ё',
        'ж' => 'Ж', 'з' => 'З', 'и' => 'И', 'й' => 'Й', 'к' => 'К', 'л' => 'Л', 'м' => 'М',
        'н' => 'Н', 'о' => 'О', 'п' => 'П', 'р' => 'Р', 'с' => 'С', 'т' => 'Т', 'у' => 'У',
        'ф' => 'Ф', 'х' => 'Х', 'ц' => 'Ц', 'ч' => 'Ч', 'ш' => 'Ш', 'щ' => 'Щ', 'ъ' => 'Ъ',
        'ы' => 'Ы', 'ь' => 'Ь', 'э' => 'Э', 'ю' => 'Ю', 'я' => 'Я',
    ];
    $initials = '';

    foreach (array_slice($parts, 0, 2) as $part) {
        if (preg_match('/^./u', $part, $match) !== 1) {
            continue;
        }

        $first = $match[0];
        $initials .= $map[$first] ?? strtoupper($first);
    }

    return $initials;
}

/**
 * Find an event by its numeric public detail id (webinar-detail.php?id=…).
 *
 * @param array<int, array<string, mixed>> $events
 * @return array<string, mixed>|null
 */
function cm_find_event_by_detail_id(array $events, int $detailId): ?array
{
    if ($detailId <= 0) {
        return null;
    }

    foreach ($events as $event) {
        if ((int) ($event['detail_id'] ?? 0) === $detailId) {
            return $event;
        }
    }

    return null;
}

/**
 * Default five-step programme for events without a hand-written scenario.
 *
 * @param array<string, mixed> $event
 * @param array<int, array<string, mixed>> $lecturers
 * @return array<int, array<string, mixed>>
 */
function cm_default_program(array $event, array $lecturers): array
{
    $duration = max(45, (int) ($event['duration_min'] ?? 90));
    $fractions = [0.0, 0.2, 0.5, 0.72, 0.9];
    $chapters = [0, 14, 29, 44, 54];
    $hasNmo = !empty($event['nmo']);
    $titles = [
        'Введение. Постановка клинической проблемы',
        'Ключевые данные и современные рекомендации',
        'Клинический разбор: алгоритм принятия решений',
        'Особые группы пациентов и междисциплинарный подход',
        $hasNmo ? 'Ответы на вопросы. Итоги и тестовый контроль НМО' : 'Ответы на вопросы. Итоги вебинара',
    ];

    $names = [];

    foreach ($lecturers as $lecturer) {
        if (!empty($lecturer['name'])) {
            $names[] = (string) $lecturer['name'];
        }
    }

    if ($names === []) {
        $names[] = 'Спикер CON-MED.RU';
    }

    $lead = $names[0];
    $second = $names[1] ?? $lead;
    $program = [];

    foreach ($titles as $index => $title) {
        $speakers = match ($index) {
            0, 1 => [$lead],
            2 => [$second],
            3 => count($names) > 1 ? [$second, $lead] : [$lead],
            default => count($names) > 1 ? [$lead, $second] : [$lead],
        };

        $program[] = [
            'offset_min' => (int) round($duration * $fractions[$index]),
            'start_sec' => $chapters[$index],
            'title' => $title,
            'speakers' => $speakers,
        ];
    }

    return $program;
}

/**
 * Full scenario of an event: lecturers with regalia, timed programme,
 * publication date, view counter and demo video stream.
 *
 * @param array<string, mixed> $data
 * @param array<string, mixed> $event
 * @return array{
 *     event: array<string, mixed>,
 *     lecturers: array<int, array<string, mixed>>,
 *     program: array<int, array<string, mixed>>,
 *     video: array<string, mixed>,
 *     published_at: string,
 *     views: int
 * }
 */
function cm_webinar_detail(array $data, array $event): array
{
    $eventId = (string) ($event['id'] ?? '');
    $detail = (array) ($data['webinar_details'][$eventId] ?? []);
    $profiles = (array) ($data['speaker_profiles'] ?? []);
    $video = (array) ($data['video_demo'] ?? []);

    if (empty($video['src'])) {
        $video = [
            'src' => 'assets/media/webinar-demo.mp4',
            'poster' => 'assets/media/webinar-poster.svg',
            'mime' => 'video/mp4',
            'duration_sec' => 60,
            'duration_label' => '01:00',
        ];
    }

    $lecturers = [];

    foreach ((array) ($event['speakers'] ?? []) as $speaker) {
        $name = (string) ($speaker['name'] ?? '');

        if ($name === '') {
            continue;
        }

        $profile = (array) ($profiles[$name] ?? []);

        $lecturers[] = [
            'name' => $name,
            'initials' => cm_initials($name),
            'degree' => (string) ($profile['degree'] ?? ''),
            'position' => (string) ($profile['position'] ?? ($speaker['credentials'] ?? '')),
            'institution' => (string) ($profile['institution'] ?? ''),
            'city' => (string) ($profile['city'] ?? ''),
            'bio' => (string) ($profile['bio'] ?? ''),
            'credentials' => (string) ($speaker['credentials'] ?? ''),
        ];
    }

    $timezone = new DateTimeZone('Europe/Moscow');
    $startsAt = new DateTimeImmutable((string) ($event['starts_at'] ?? 'now'), $timezone);
    $source = (array) ($detail['program'] ?? []);

    if ($source === []) {
        $source = cm_default_program($event, $lecturers);
    }

    $program = [];
    $count = count($source);
    $totalDuration = max(1, (int) ($event['duration_min'] ?? 90));

    foreach ($source as $index => $item) {
        $offset = max(0, (int) ($item['offset_min'] ?? 0));
        $nextOffset = $index + 1 < $count
            ? max($offset + 1, (int) ($source[$index + 1]['offset_min'] ?? ($offset + 1)))
            : max($offset + 1, $totalDuration);
        $speakerNames = array_values(array_filter(array_map('strval', (array) ($item['speakers'] ?? []))));
        $startSec = max(0, (int) ($item['start_sec'] ?? 0));

        $program[] = [
            'offset_min' => $offset,
            'time' => $startsAt->modify('+' . $offset . ' minutes')->format('H:i'),
            'duration_min' => $nextOffset - $offset,
            'start_sec' => $startSec,
            'timecode' => cm_format_timecode($startSec),
            'title' => (string) ($item['title'] ?? ''),
            'speakers' => $speakerNames,
            'speaker_line' => implode(', ', $speakerNames),
        ];
    }

    $publishedAt = (string) ($detail['published_at'] ?? '');

    if ($publishedAt === '') {
        $publishedAt = $startsAt->modify('-7 days')->format('Y-m-d');
    }

    return [
        'event' => $event,
        'lecturers' => $lecturers,
        'program' => $program,
        'video' => $video,
        'published_at' => $publishedAt,
        'views' => (int) ($event['views'] ?? 0),
    ];
}

/**
 * Encode data for a non-executable <script type="application/json"> island.
 * HEX flags make the payload safe inside HTML and CSP-friendly (no inline JS).
 *
 * @param array<string, mixed> $value
 */
function cm_json(array $value): string
{
    return (string) json_encode(
        $value,
        JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT
        | JSON_THROW_ON_ERROR
    );
}
