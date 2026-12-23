<?php

/**
 * Ways of asking the server's clock, which runs on UTC, for a calendar date.
 * Timestamps like now() or now()->subDays() stay allowed.
 */
const SERVER_TODAY = '/'
    .'(?<!function )(?<![\w>$:])today\('    // today(), but not defining one
    .'|::today\('                           // CarbonImmutable::today(), Date::today()
    .'|parse\([\'"](today|now)[\'"]'        // Carbon::parse('today')
    .'|(?<![\w>$:])date\('                  // date('Y-m-d')
    .'|now\(\)->(startOf|endOf|toDateString|format|day\b|month\b|year\b)'
    .'/';

/**
 * The PHP code in a file, with its comments removed.
 */
function codeWithoutComments(string $path): string
{
    return collect(token_get_all((string) file_get_contents($path)))
        ->reject(fn (array|string $token) => is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true))
        ->map(fn (array|string $token) => is_array($token) ? $token[1] : $token)
        ->implode('');
}

/**
 * @return list<string>
 */
function phpFilesIn(string ...$directories): array
{
    return collect($directories)
        ->flatMap(fn (string $directory) => iterator_to_array(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS))))
        ->filter(fn (SplFileInfo $file) => $file->getExtension() === 'php')
        ->map(fn (SplFileInfo $file) => (string) $file->getRealPath())
        ->values()
        ->all();
}

/*
 * "Today" is decided with the family's timezone through Tenant::today(),
 * Family::today() or Family::dateOf() (ADR 0013).
 */
test('app code and routes never ask the server for today', function () {
    $root = (string) realpath(__DIR__.'/../..');

    $offenders = collect(phpFilesIn($root.'/app', $root.'/routes'))
        ->filter(fn (string $path) => preg_match(SERVER_TODAY, codeWithoutComments($path)) === 1)
        ->map(fn (string $path) => str_replace($root.'/', '', $path))
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});

test('the guard catches each way of asking the server for today, and nothing else', function (string $code, bool $caught) {
    expect(preg_match(SERVER_TODAY, $code) === 1)->toBe($caught);
})->with([
    'today()' => ['$date = today();', true],
    'CarbonImmutable::today()' => ['$date = CarbonImmutable::today();', true],
    'Date::now()->startOfMonth()' => ['$month = Date::now()->startOfMonth();', true],
    'now()->toDateString()' => ['$date = now()->toDateString();', true],
    'now()->format()' => ["\$date = now()->format('Y-m-d');", true],
    'CarbonImmutable::now()->day' => ['$day = CarbonImmutable::now()->day;', true],
    'Carbon::parse(today)' => ["\$date = Carbon::parse('today');", true],
    'date()' => ["\$date = date('Y-m-d');", true],
    'a timestamp' => ["\$model->forceFill(['archived_at' => now()]);", false],
    'a timestamp cutoff' => ['$query->where(\'deleted_at\', \'<=\', now()->subDays(30));', false],
    'the family\'s today' => ['$today = $tenant->today();', false],
    'defining today' => ['public function today(): CarbonImmutable', false],
    'an update' => ['$model->update($data);', false],
    'a prop named today' => ["'today' => \$tenant->today()->toDateString(),", false],
]);

test('comments that mention today() are not code', function () {
    $path = tempnam(sys_get_temp_dir(), 'guard');
    file_put_contents($path, "<?php\n/** Never call today() here. */\n// or CarbonImmutable::today()\n\$today = \$tenant->today();\n");

    expect(preg_match(SERVER_TODAY, codeWithoutComments($path)))->toBe(0);

    unlink($path);
});
