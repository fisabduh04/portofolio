<?php

test('internal pages use one breadcrumb as their only page heading', function () {
    $views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../../resources/views'));
    $pageCount = 0;

    foreach ($views as $file) {
        if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }

        $source = preg_replace('/{{--.*?--}}/s', '', file_get_contents($file->getPathname()));

        if (! str_contains($source, '<x-layout.layout>')) {
            continue;
        }

        $pageCount++;
        expect(substr_count($source, '<x-breadcrumb '), $file->getPathname())->toBe(1);
        expect(preg_match('/<h1\b/i', $source), $file->getPathname())->toBe(0);
        expect($source, $file->getPathname())->not->toContain('hideTitle');
    }

    expect($pageCount)->toBeGreaterThan(0);
});
