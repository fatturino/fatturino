<?php

declare(strict_types=1);

/**
 * Formats the PHP preamble of Livewire 4 single-file components.
 *
 * Blade markup is deliberately left untouched. Pint formats PHP syntax while
 * this script adds line breaks around statement and block boundaries that Pint
 * does not enforce for already-valid compact code.
 *
 * Usage:
 *   php scripts/format-livewire-sfcs.php --check
 *   php scripts/format-livewire-sfcs.php --write
 */
const COMPONENT_DIRECTORY = __DIR__.'/../resources/views/pages';

$write = in_array('--write', $argv, true);
$check = in_array('--check', $argv, true);

if ($write === $check) {
    fwrite(STDERR, "Use exactly one of --check or --write.\n");

    exit(2);
}

$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(COMPONENT_DIRECTORY));
$invalidFiles = [];

foreach ($files as $file) {
    if (! $file->isFile() || $file->getExtension() !== 'php' || ! str_ends_with($file->getFilename(), '.blade.php')) {
        continue;
    }

    $path = $file->getPathname();
    $contents = file_get_contents($path);
    $preambleEnd = strpos($contents, '?>');

    if ($preambleEnd === false) {
        continue;
    }

    $preamble = substr($contents, 0, $preambleEnd + 2);

    if (! str_contains($preamble, 'extends Component')) {
        continue;
    }

    $formatted = formatPreamble($preamble);

    if ($preamble === $formatted) {
        continue;
    }

    $relativePath = substr($path, strlen(__DIR__.'/..') + 1);

    if ($write) {
        file_put_contents($path, $formatted.substr($contents, $preambleEnd + 2));
        fwrite(STDOUT, "Formatted {$relativePath}\n");

        continue;
    }

    $invalidFiles[] = $relativePath;
}

if ($invalidFiles !== []) {
    fwrite(STDERR, "Compact PHP statements found in Livewire SFCs:\n");

    foreach ($invalidFiles as $path) {
        fwrite(STDERR, " - {$path}\n");
    }

    fwrite(STDERR, "Run: php scripts/format-livewire-sfcs.php --write\n");

    exit(1);
}

fwrite(STDOUT, "Livewire SFC PHP preambles are formatted.\n");

function formatPreamble(string $preamble): string
{
    $imports = extractImports($preamble);
    $temporaryFile = tempnam(sys_get_temp_dir(), 'fatturino-livewire-sfc-');

    if ($temporaryFile === false) {
        throw new RuntimeException('Unable to create a temporary PHP file.');
    }

    try {
        file_put_contents($temporaryFile, $preamble);
        runPint($temporaryFile);
        file_put_contents($temporaryFile, expandStatements((string) file_get_contents($temporaryFile)));
        file_put_contents($temporaryFile, normalizeTernaryIndentation((string) file_get_contents($temporaryFile)));
        runPint($temporaryFile);

        $formatted = restoreSfcClassDeclaration((string) file_get_contents($temporaryFile));

        return rtrim(restoreMissingImports($formatted, $imports))."\n?>";
    } finally {
        @unlink($temporaryFile);
    }
}

/** @return array<int, string> */
function extractImports(string $source): array
{
    preg_match_all('/^use\s+[^;]+;$/m', $source, $matches);

    return $matches[0];
}

/** @param array<int, string> $imports */
function restoreMissingImports(string $source, array $imports): string
{
    $missingImports = array_values(array_filter(
        $imports,
        fn (string $import): bool => ! str_contains($source, $import),
    ));

    if ($missingImports === []) {
        return $source;
    }

    $classOffset = strpos($source, 'new ');

    if ($classOffset === false) {
        throw new RuntimeException('Unable to restore Blade-only imports in a Livewire SFC preamble.');
    }

    return substr($source, 0, $classOffset)
        .implode("\n", $missingImports)."\n\n"
        .substr($source, $classOffset);
}

function runPint(string $path): void
{
    $pint = escapeshellarg(__DIR__.'/../vendor/bin/pint');
    $command = "{$pint} ".escapeshellarg($path).' --quiet 2>&1';
    exec($command, $output, $exitCode);

    if ($exitCode !== 0) {
        throw new RuntimeException("Pint could not format a Livewire SFC preamble:\n".implode("\n", $output));
    }
}

function restoreSfcClassDeclaration(string $source): string
{
    return (string) preg_replace(
        '/(new\s+(?:#\[[\s\S]*?\]\s*)?class\s+extends\s+Component)\s*\n\{/',
        '$1 {',
        $source,
        1,
    );
}

function normalizeTernaryIndentation(string $source): string
{
    $lines = explode("\n", $source);

    foreach ($lines as $index => $line) {
        if (! preg_match('/^\s*(?:\?\??|:)\s+/', $line)) {
            continue;
        }

        for ($previousIndex = $index - 1; $previousIndex >= 0; $previousIndex--) {
            if (trim($lines[$previousIndex]) === '') {
                continue;
            }

            preg_match('/^(\s*)/', $lines[$previousIndex], $matches);

            // Keep ? and : arms aligned. Nesting ":" under "?" made Pint rewrite
            // nearby multiline expressions on every pass (non-idempotent --check).
            if (preg_match('/^\s*(?:\?\??|:)\s+/', $lines[$previousIndex])) {
                $lines[$index] = $matches[1].ltrim($line);
            } else {
                $lines[$index] = $matches[1].'    '.ltrim($line);
            }

            break;
        }
    }

    return implode("\n", $lines);
}

function expandStatements(string $source): string
{
    $output = '';
    $parenthesisDepth = 0;
    $interpolationDepth = 0;
    $indentLevel = 0;
    $previousToken = null;
    $skipWhitespace = false;
    $pendingIndent = false;
    $braceStack = [];

    $indent = static fn (int $level): string => str_repeat('    ', max(0, $level));

    foreach (token_get_all($source) as $token) {
        $text = is_array($token) ? $token[1] : $token;
        $tokenId = is_array($token) ? $token[0] : null;

        if ($tokenId === T_WHITESPACE && ($skipWhitespace || $pendingIndent)) {
            continue;
        }

        $skipWhitespace = false;

        if ($text === '(') {
            $parenthesisDepth++;
        }

        if ($text === ')') {
            $parenthesisDepth--;
        }

        // "{$var}" / "${var}" interpolation braces are not statement blocks.
        if ($tokenId === T_CURLY_OPEN || $tokenId === T_DOLLAR_OPEN_CURLY_BRACES) {
            if ($pendingIndent) {
                $output .= $indent($indentLevel);
                $pendingIndent = false;
            }

            $interpolationDepth++;
            $output .= $text;
            $previousToken = $tokenId;

            continue;
        }

        $isDynamicProperty = $text === '{' && $previousToken === T_OBJECT_OPERATOR;

        if ($text === '{') {
            $braceStack[] = $isDynamicProperty;

            if ($isDynamicProperty) {
                if ($pendingIndent) {
                    $output .= $indent($indentLevel);
                    $pendingIndent = false;
                }

                $output .= $text;
                $previousToken = $tokenId;

                continue;
            }

            $output = rtrim($output)."\n".$indent($indentLevel)."{\n";
            $indentLevel++;
            $pendingIndent = true;
            $skipWhitespace = true;
            $previousToken = $tokenId;

            continue;
        }

        if ($text === '}') {
            if ($interpolationDepth > 0) {
                if ($pendingIndent) {
                    $output .= $indent($indentLevel);
                    $pendingIndent = false;
                }

                $interpolationDepth--;
                $output .= $text;
                $previousToken = $tokenId;

                continue;
            }

            $isDynamicProperty = array_pop($braceStack) === true;

            if ($isDynamicProperty) {
                if ($pendingIndent) {
                    $output .= $indent($indentLevel);
                    $pendingIndent = false;
                }

                $output .= $text;
                $previousToken = $tokenId;

                continue;
            }

            $indentLevel = max(0, $indentLevel - 1);
            $output = rtrim($output)."\n".$indent($indentLevel)."}\n";
            $pendingIndent = true;
            $skipWhitespace = true;
            $previousToken = $tokenId;

            continue;
        }

        if ($text === ';' && $parenthesisDepth === 0) {
            if ($pendingIndent) {
                $output .= $indent($indentLevel);
                $pendingIndent = false;
            }

            $output = rtrim($output).";\n";
            $pendingIndent = true;
            $skipWhitespace = true;
            $previousToken = $tokenId;

            continue;
        }

        if ($pendingIndent) {
            $output .= $indent($indentLevel);
            $pendingIndent = false;
        }

        $output .= $text;

        if ($tokenId !== T_WHITESPACE) {
            $previousToken = $tokenId;
        }
    }

    return rtrim($output)."\n";
}
