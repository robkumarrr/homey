<?php

/*
 * The server's clock runs on UTC, so "today" is decided with the family's
 * timezone through Tenant::today() or Family::today() (ADR 0013).
 */
test('app code never asks the server for today', function () {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../../app', FilesystemIterator::SKIP_DOTS));

    $offenders = collect(iterator_to_array($files))
        ->filter(fn (SplFileInfo $file) => $file->getExtension() === 'php')
        ->filter(fn (SplFileInfo $file) => preg_match('/(?<!function )(?<![\w>$:])today\(|::today\(|now\(\)->(startOf|toDateString)/', (string) file_get_contents($file->getPathname())) === 1)
        ->map(fn (SplFileInfo $file) => str_replace(realpath(__DIR__.'/../..').'/', '', (string) $file->getRealPath()))
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});
