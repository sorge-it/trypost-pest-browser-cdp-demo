<?php

declare(strict_types=1);

// Compares the reports in the directory of the first argument test by test and prints Markdown.
// The optional second argument explains tests that it names in backticks. Fails when a test fails
// only with this package without an explanation, or is missing from its run.

/**
 * The failure of each test, an empty string for a test that passes and null for a skipped one.
 *
 * @return array<string, string|null>
 */
function results(string $file): array
{
    if (! is_file($file)) {
        fwrite(STDERR, "No report $file: the run did not end. See its log.\n");
        exit(2);
    }

    $results = [];

    foreach (new SimpleXMLElement((string) file_get_contents($file))->xpath('//testcase') ?: [] as $case) {
        $name = preg_replace('/^.*\\\\Tests\\\\|^Tests\\\\/', '', strtr((string) $case['classname'], '.', '\\')).' › '.$case['name'];
        // Pest puts the name of the test before the message.
        $results[$name] = isset($case->skipped) ? null : str_replace((string) $case['name'], '', trim(($case->failure ?? '').($case->error ?? '')));
    }

    return $results;
}

$packages = ['original' => 'pest-plugin-browser', 'cdp' => 'pest-plugin-browser-cdp'];
$original = results($argv[1].'/original.xml');
$cdp = results($argv[1].'/cdp.xml');
$onlyOriginal = 'fail only with '.$packages['original'];
$onlyCdp = 'fail only with '.$packages['cdp'];
$missing = 'are missing from the run with '.$packages['cdp'];
$groups = ['pass with both' => [], 'fail with both' => [], $onlyOriginal => [], $onlyCdp => [], $missing => [], 'are missing from the run with '.$packages['original'] => [], 'are skipped with one' => [], 'are skipped with both' => []];

foreach ($original + $cdp as $name => $unused) {
    $group = match (true) {
        ! array_key_exists($name, $cdp) => $missing,
        ! array_key_exists($name, $original) => 'are missing from the run with '.$packages['original'],
        ! isset($original[$name]) && ! isset($cdp[$name]) => 'are skipped with both',
        // A test can skip itself by the time of day, and the runs start at different times.
        ! isset($original[$name], $cdp[$name]) => 'are skipped with one',
        $original[$name] === '' && $cdp[$name] === '' => 'pass with both',
        $original[$name] !== '' && $cdp[$name] !== '' => 'fail with both',
        $original[$name] !== '' => $onlyOriginal,
        default => $onlyCdp,
    };
    $groups[$group][$name] = ($cdp[$name] ?? '') ?: $original[$name] ?? '';
}

preg_match_all('/`([^`]+ › [^`]+)`/', isset($argv[2]) ? (string) file_get_contents($argv[2]) : '', $explained);
// A name without its data set covers each data set of the test.
$covers = fn (string $test, string $name): bool => $name === $test || str_starts_with($name, $test.' with ');
$unexplained = array_filter(array_keys($groups[$onlyCdp]), fn (string $name): bool => ! array_any($explained[1], fn (string $test): bool => $covers($test, $name)));
$unknown = array_filter($explained[1], fn (string $test): bool => ! array_any(array_keys($original + $cdp), fn (string $name): bool => $covers($test, $name)));

echo "| Tests that | Number |\n|---|---:|\n";

foreach ($groups as $group => $tests) {
    printf("| %s | %d |\n", $group, count($tests));
}

echo "\n| One run with | Wall time | CPU time | Peak memory |\n|---|---:|---:|---:|\n";

foreach ($packages as $stack => $package) {
    $run = json_decode((string) file_get_contents($argv[1].'/'.$stack.'.json'), true, flags: JSON_THROW_ON_ERROR);
    printf("| %s | %d s | %d s | %d MB |\n", $package, round($run['seconds']), round($run['cpu']), $run['megabytes']);
}

foreach (array_filter(array_slice($groups, 1)) as $group => $tests) {
    printf("\n**Tests that %s**\n\n", $group);

    foreach ($tests as $name => $failure) {
        printf("- `%s`%s\n", $name, in_array($name, $unexplained, true) ? ' (**not explained**)' : '');

        if ($failure !== '') {
            $line = trim((string) preg_replace('/\s+/', ' ', strtr($failure, '`', "'")));
            printf("  - `%s`\n", mb_strimwidth($line, 0, 240, '…'));
        }
    }
}

if ($unknown !== []) {
    printf("\n**Explained, but not in the runs**\n\n- `%s`\n", implode("`\n- `", $unknown));
}

// Without a test that passes, the setup is broken and the comparison says nothing.
exit($groups['pass with both'] !== [] && $unexplained === [] && $groups[$missing] === [] ? 0 : 1);
