<?php
// Challenge 2: /challenge/bigfile.txt.xz or .7z, smaller than 30 KB, that decompresses
// to exactly the original big file.
//
// The original checked the MD5 of the *compressed* file, which changes with the
// compressor version/level, so correct answers could fail. Here the archive is
// decompressed (streamed, size- and time-capped) and the *content* is compared to the
// known SHA-256 of the generated file. Nothing written by the candidate is trusted.
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

const MAX_COMPRESSED = 30 * 1024;
const ORIGINAL_SIZE = 118000000;
const ORIGINAL_SHA256 = '53226d791936dffc3353a55b673241094e676ad8502dd80ddef82dc8731eb7fd';
const TIME_LIMIT = 60;

$candidates = [
    '/challenge/bigfile.txt.xz' => ['xz', '--decompress', '--stdout', '--'],
    '/challenge/bigfile.txt.7z' => ['7z', 'x', '-so', '-bd', '-y'],
];

clearstatcache();
$tried = [];
foreach ($candidates as $path => $cmd) {
    if (!file_exists($path) && !is_link($path)) {
        continue;
    }
    $name = basename($path);
    if (is_link($path) || !is_file($path)) {
        $tried[] = "$name is not a regular file";
        continue;
    }
    $size = filesize($path);
    if ($size >= MAX_COMPRESSED) {
        $tried[] = sprintf('%s is %s KB (must be under %d KB)', $name, number_format($size / 1024, 1), MAX_COMPRESSED / 1024);
        continue;
    }
    $result = decompress_and_hash(array_merge($cmd, [$path]));
    if ($result === true) {
        echo 'success';
        exit;
    }
    $tried[] = "$name: $result";
}

echo $tried
    ? 'failure: ' . implode('; ', $tried)
    : 'failure: no /challenge/bigfile.txt.xz or /challenge/bigfile.txt.7z found';

/** Stream the decompressor's output into SHA-256. Returns true, or a reason string. */
function decompress_and_hash(array $cmd)
{
    $proc = proc_open($cmd, [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
    if (!is_resource($proc)) {
        return 'could not run the decompressor';
    }
    stream_set_blocking($pipes[1], false);
    $ctx = hash_init('sha256');
    $total = 0;
    $deadline = time() + TIME_LIMIT;
    $reason = null;

    while (!feof($pipes[1])) {
        if (time() > $deadline) { $reason = 'took too long to decompress'; break; }
        $r = [$pipes[1]]; $w = null; $e = null;
        if (stream_select($r, $w, $e, 1) === 0) { continue; }
        $chunk = fread($pipes[1], 1 << 20);
        if ($chunk === false || $chunk === '') { continue; }
        $total += strlen($chunk);
        if ($total > ORIGINAL_SIZE) { $reason = 'decompresses to more data than the original'; break; }
        hash_update($ctx, $chunk);
    }
    fclose($pipes[1]);
    if ($reason !== null) {
        proc_terminate($proc, 9);
    }
    $exit = proc_close($proc);

    if ($reason !== null) return $reason;
    if ($exit !== 0) return 'is not a valid archive';
    if ($total !== ORIGINAL_SIZE || hash_final($ctx) !== ORIGINAL_SHA256) {
        return 'does not decompress to the original bigfile.txt';
    }
    return true;
}
