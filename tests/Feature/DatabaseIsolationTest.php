<?php

it('exposes only a single in-memory SQLite database', function () {
    expect(app()->environment())->toBe('testing')
        ->and(array_keys(config('database.connections')))->toBe(['sqlite'])
        ->and(DB::connection()->getDatabaseName())->toBe(':memory:')
        ->and(DB::selectOne("SELECT file FROM pragma_database_list WHERE name = 'main'")->file)->toBe('')
        ->and(DB::select("SELECT name FROM pragma_database_list WHERE name NOT IN ('main', 'temp') OR file <> ''"))->toBeEmpty();
});

it('rejects unsafe settings before database refresh', function (string $key, mixed $value) {
    $previous = config($key);
    try {
        config([$key => $value]);
        expect(fn () => $this->beforeRefreshingDatabase())->toThrow(
            RuntimeException::class, 'Unsafe effective test connection.'
        );
    } finally {
        config([$key => $previous]);
    }
})->with([
    'other default' => ['database.default', 'mysql'],
    'file database' => ['database.connections.sqlite.database', 'blocked.sqlite'],
    'URL override' => ['database.connections.sqlite.url', 'sqlite:///blocked'],
    'additional connection' => ['database.connections', ['sqlite' => [], 'other' => []]],
]);
