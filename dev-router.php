<?php

declare(strict_types=1);

/**
 * Development-only router for PHP's built-in web server.
 *
 *   php -S localhost:8000 dev-router.php
 *
 * PHP's built-in server ignores HTTP Range requests, which makes <video> and
 * <audio> elements non-seekable in Chrome during local development. This
 * router adds byte-range support for the local demo media (assets/media/*.mp4
 * and *.wav) and returns false for everything else so the built-in server
 * keeps handling pages, CSS and JS normally.
 *
 * Production web servers (Nginx/Apache) support Range natively — this file is
 * not needed there and is excluded from deployment.
 */

$cmMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

if ($cmMethod !== 'GET' && $cmMethod !== 'HEAD') {
    return false;
}

$cmPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');

if (!str_starts_with($cmPath, '/assets/media/')) {
    return false;
}

$cmExtension = strtolower(pathinfo($cmPath, PATHINFO_EXTENSION));

if (!in_array($cmExtension, ['mp4', 'wav'], true)) {
    return false;
}

$cmMediaRoot = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'media');
$cmFile = realpath(__DIR__ . str_replace('/', DIRECTORY_SEPARATOR, rawurldecode($cmPath)));

if (
    $cmMediaRoot === false ||
    $cmFile === false ||
    !str_starts_with($cmFile, $cmMediaRoot . DIRECTORY_SEPARATOR) ||
    !is_file($cmFile)
) {
    return false;
}

$cmSize = filesize($cmFile);

if ($cmSize === false) {
    return false;
}

$cmContentType = $cmExtension === 'mp4' ? 'video/mp4' : 'audio/wav';
$cmStart = 0;
$cmEnd = $cmSize - 1;
$cmPartial = false;
$cmRangeHeader = (string) ($_SERVER['HTTP_RANGE'] ?? '');

if ($cmRangeHeader !== '' && preg_match('/^bytes=(\d*)-(\d*)$/i', trim($cmRangeHeader), $cmMatches) === 1) {
    $cmFrom = $cmMatches[1];
    $cmTo = $cmMatches[2];

    if ($cmFrom === '' && $cmTo === '') {
        $cmRangeHeader = '';
    } elseif ($cmFrom === '') {
        // Suffix range: last N bytes.
        $cmSuffix = (int) $cmTo;
        $cmStart = max(0, $cmSize - $cmSuffix);
        $cmPartial = true;
    } else {
        $cmStart = (int) $cmFrom;
        $cmEnd = $cmTo === '' ? $cmSize - 1 : min($cmSize - 1, (int) $cmTo);
        $cmPartial = true;
    }

    if ($cmStart > $cmEnd || $cmStart >= $cmSize) {
        header('HTTP/1.1 416 Range Not Satisfiable');
        header('Content-Range: bytes */' . $cmSize);
        exit;
    }
}

$cmLength = $cmEnd - $cmStart + 1;

if ($cmPartial) {
    header('HTTP/1.1 206 Partial Content');
    header('Content-Range: bytes ' . $cmStart . '-' . $cmEnd . '/' . $cmSize);
} else {
    header('HTTP/1.1 200 OK');
}

header('Content-Type: ' . $cmContentType);
header('Accept-Ranges: bytes');
header('Content-Length: ' . $cmLength);
header('Cache-Control: public, max-age=3600');
header('X-Content-Type-Options: nosniff');

if ($cmMethod === 'HEAD') {
    exit;
}

$cmHandle = fopen($cmFile, 'rb');

if ($cmHandle === false) {
    return false;
}

fseek($cmHandle, $cmStart);
$cmRemaining = $cmLength;

while ($cmRemaining > 0 && !feof($cmHandle)) {
    $cmChunk = fread($cmHandle, min(8192, $cmRemaining));

    if ($cmChunk === false) {
        break;
    }

    echo $cmChunk;
    $cmRemaining -= strlen($cmChunk);
}

fclose($cmHandle);
exit;
