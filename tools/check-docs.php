<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$files = array_merge([$root . '/README.md'], paths($root . '/docs/*.md'));
$errors = [];
foreach ($files as $file) {
    $text = file_get_contents($file);
    if ($text === false) {
        $errors[] = 'Cannot read ' . $file;
        continue;
    }

    preg_match_all(
        '/^(\x60{3,})php(?:\h+\[[^\]\r\n]+\])?\h*\R(.*?)^\1\h*$/ms',
        $text,
        $blocks,
        PREG_SET_ORDER | PREG_OFFSET_CAPTURE,
    );
    foreach ($blocks as $block) {
        $code = $block[2][0];
        $line = 1 + substr_count(substr($text, offset: 0, length: $block[2][1]), needle: "\n");
        $error = lint_php($code);
        if ($error !== null) {
            $errors[] = sprintf('%s:%d: %s', $file, $line, $error);
        }
    }

    $prose = preg_replace('/^(\x60{3,})[^\r\n]*\R.*?^\1\h*$/ms', replacement: '', subject: $text) ?? $text;
    preg_match_all('/\]\(([^)]+)\)/', $prose, $links);
    foreach ($links[1] as $link) {
        $target = explode('#', $link, limit: 2)[0];
        if (
            $target !== ''
            && !preg_match('/^[a-z][a-z0-9+.-]*:\/\//i', $target)
            && !file_exists(dirname($file) . '/' . urldecode($target))
        ) {
            $errors[] = $file . ': missing link target ' . $target;
        }
    }
}

foreach (paths($root . '/docs/examples/*.php') as $example) {
    $code = file_get_contents($example);
    if ($code === false) {
        $errors[] = 'Cannot read ' . $example;
        continue;
    }

    $error = lint_php($code);
    if ($error !== null) {
        $errors[] = $example . ': ' . $error;
    }
}

if ($errors !== []) {
    fwrite(STDERR, implode("\n", $errors) . "\n");
    exit(1);
}

echo "Documentation links and PHP examples passed.\n";

/**
 * @return list<string>
 */
function paths(string $pattern): array
{
    $files = glob($pattern);

    return $files === false ? [] : $files;
}

function lint_php(string $code): ?string
{
    $pipes = [];
    $process = proc_open([PHP_BINARY, '-n', '-l'], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes);
    if ($process === false) {
        return 'Could not start the PHP syntax checker.';
    }

    $input = $pipes[0] ?? null;
    $output = $pipes[1] ?? null;
    $errors = $pipes[2] ?? null;
    if (!is_resource($input) || !is_resource($output) || !is_resource($errors)) {
        proc_terminate($process);
        proc_close($process);

        return 'Could not open pipes for the PHP syntax checker.';
    }

    fwrite($input, str_contains($code, '<?php') ? $code : "<?php\n" . $code);
    fclose($input);
    $stdout = stream_get_contents($output);
    fclose($output);
    $stderr = stream_get_contents($errors);
    fclose($errors);

    return proc_close($process) === 0 ? null : trim((string) $stdout . (string) $stderr);
}
