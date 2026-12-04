#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Bump Fatturino release version across VERSION, changelogs, and Docker-related pins.
 *
 * Usage:
 *   php scripts/bump-version.php 0.1.0
 *   php scripts/bump-version.php patch|minor|major
 *   php scripts/bump-version.php --dry-run minor
 */
$root = dirname(__DIR__);
$args = array_slice($argv, 1);
$dryRun = false;

if (($args[0] ?? null) === '--dry-run') {
    $dryRun = true;
    array_shift($args);
}

$spec = $args[0] ?? null;
if ($spec === null || in_array($spec, ['-h', '--help'], true)) {
    fwrite(STDERR, "Usage: php scripts/bump-version.php [--dry-run] <X.Y.Z|patch|minor|major>\n");
    exit($spec === null ? 1 : 0);
}

$current = trim((string) file_get_contents($root.'/VERSION'));
if (! preg_match('/^\d+\.\d+\.\d+$/', $current)) {
    fail("VERSION must be semver X.Y.Z, got: {$current}");
}

$next = resolveNextVersion($current, $spec);
$today = (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Y-m-d');

$updates = [
    'VERSION' => $next."\n",
    'CHANGELOG.md' => bumpChangelog($root.'/CHANGELOG.md', $next, $today),
    'CHANGELOG.en.md' => bumpChangelog($root.'/CHANGELOG.en.md', $next, $today),
    '.env.example' => replaceLineValue($root.'/.env.example', 'APP_VERSION', $next),
    'Dockerfile' => preg_replace(
        '/^ARG APP_VERSION="[^"]*"$/m',
        'ARG APP_VERSION="'.$next.'"',
        file_get_contents($root.'/Dockerfile') ?: fail('Cannot read Dockerfile'),
        1,
        $count,
    ) ?? fail('Failed to update Dockerfile'),
    'docker-compose.yml' => preg_replace(
        '/APP_VERSION: \$\{APP_VERSION:-[^}]+\}/',
        'APP_VERSION: ${APP_VERSION:-'.$next.'}',
        file_get_contents($root.'/docker-compose.yml') ?: fail('Cannot read docker-compose.yml'),
        1,
        $composeCount,
    ) ?? fail('Failed to update docker-compose.yml'),
    'README.md' => preg_replace(
        '/Versione corrente: \[`[^`]+`\]\(VERSION\)/',
        'Versione corrente: [`'.$next.'`](VERSION)',
        file_get_contents($root.'/README.md') ?: fail('Cannot read README.md'),
        1,
        $readmeCount,
    ) ?? fail('Failed to update README.md'),
];

if (($count ?? 0) !== 1) {
    fail('Dockerfile ARG APP_VERSION line not found exactly once');
}
if (($composeCount ?? 0) !== 1) {
    fail('docker-compose.yml APP_VERSION default not found exactly once');
}
if (($readmeCount ?? 0) !== 1) {
    fail('README.md current-version line not found exactly once');
}

foreach ($updates as $relative => $contents) {
    if (! is_string($contents)) {
        fail("Invalid contents for {$relative}");
    }
    if ($dryRun) {
        echo "[dry-run] would write {$relative}\n";

        continue;
    }
    if (file_put_contents($root.'/'.$relative, $contents) === false) {
        fail("Failed to write {$relative}");
    }
    echo "updated {$relative}\n";
}

echo $dryRun
    ? "dry-run: {$current} -> {$next} (tag would be v{$next})\n"
    : "bumped {$current} -> {$next} (tag after merge: v{$next})\n";

exit(0);

function resolveNextVersion(string $current, string $spec): string
{
    if (preg_match('/^\d+\.\d+\.\d+$/', $spec) === 1) {
        if (version_compare($spec, $current, '<=')) {
            fail("New version {$spec} must be greater than current {$current}");
        }

        return $spec;
    }

    [$major, $minor, $patch] = array_map('intval', explode('.', $current));

    return match ($spec) {
        'major' => ($major + 1).'.0.0',
        'minor' => $major.'.'.($minor + 1).'.0',
        'patch' => $major.'.'.$minor.'.'.($patch + 1),
        default => fail("Unknown bump spec: {$spec}"),
    };
}

function bumpChangelog(string $path, string $version, string $date): string
{
    $contents = file_get_contents($path);
    if ($contents === false) {
        fail("Cannot read {$path}");
    }

    if (str_contains($contents, "## [{$version}]")) {
        fail("Changelog already contains ## [{$version}] in {$path}");
    }

    if (! preg_match('/^## \[Unreleased\]\s*\n/m', $contents, $match, PREG_OFFSET_CAPTURE)) {
        fail("Missing ## [Unreleased] in {$path}");
    }

    $unreleasedHeaderEnd = $match[0][1] + strlen($match[0][0]);
    if (! preg_match('/^## \[/m', $contents, $next, PREG_OFFSET_CAPTURE, $unreleasedHeaderEnd)) {
        fail("Missing version section after Unreleased in {$path}");
    }

    $nextHeaderStart = $next[0][1];
    $body = substr($contents, $unreleasedHeaderEnd, $nextHeaderStart - $unreleasedHeaderEnd);
    $body = rtrim($body, "\n");

    if ($body === '') {
        fail("Unreleased section is empty in {$path}; add changelog entries before bumping");
    }

    $replacement = "## [Unreleased]\n\n## [{$version}] - {$date}\n\n".$body."\n\n";

    return substr($contents, 0, $match[0][1]).$replacement.substr($contents, $nextHeaderStart);
}

function replaceLineValue(string $path, string $key, string $value): string
{
    $contents = file_get_contents($path);
    if ($contents === false) {
        fail("Cannot read {$path}");
    }

    $updated = preg_replace('/^'.preg_quote($key, '/').'=.*$/m', $key.'='.$value, $contents, 1, $count);
    if ($updated === null || $count !== 1) {
        fail("{$key}= line not found exactly once in {$path}");
    }

    return $updated;
}

function fail(string $message): never
{
    fwrite(STDERR, $message."\n");
    exit(1);
}
