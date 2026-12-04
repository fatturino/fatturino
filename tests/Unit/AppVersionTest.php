<?php

it('resolves app.version from the VERSION file', function () {
    $version = trim((string) file_get_contents(base_path('VERSION')));

    expect($version)->toMatch('/^\d+\.\d+\.\d+$/')
        ->and(config('app.version'))->toBe($version);
});
