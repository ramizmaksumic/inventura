<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use PDO;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = require dirname(__DIR__).'/bootstrap/app.php';
        $this->traitsUsedByTest = array_flip(class_uses_recursive(static::class));
        $app->loadEnvironmentFrom('.env.testing');

        if ($app->configurationIsCached() || ! is_file($app->environmentFilePath())) {
            throw new RuntimeException('Tests require uncached configuration and .env.testing.');
        }

        // Remove every other connection before any service provider can resolve it.
        $app->afterBootstrapping(LoadConfiguration::class, function (Application $app) {
            $config = $app['config'];
            $sqlite = $config->get('database.connections.sqlite');
            if (! $app->environment('testing') || $config->get('app.env') !== 'testing'
                || $config->get('database.default') !== 'sqlite'
                || ($sqlite['driver'] ?? null) !== 'sqlite'
                || ($sqlite['database'] ?? null) !== ':memory:'
                || ! empty($sqlite['url']) || isset($sqlite['read']) || isset($sqlite['write'])) {
                throw new RuntimeException('Unsafe test database configuration.');
            }

            $config->set('database.connections', ['sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ]]);
            $config->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        });

        $app->make(Kernel::class)->bootstrap();
        self::verifyDatabase($app);

        return $app;
    }

    protected static function verifyDatabase(Application $app): void
    {
        $config = $app['config'];
        $connections = $config->get('database.connections');
        $sqlite = $connections['sqlite'] ?? [];
        if (! $app->environment('testing') || $app['db']->getDefaultConnection() !== 'sqlite'
            || array_keys($connections) !== ['sqlite'] || ($sqlite['driver'] ?? null) !== 'sqlite'
            || ($sqlite['database'] ?? null) !== ':memory:'
            || isset($sqlite['url']) || isset($sqlite['read']) || isset($sqlite['write'])) {
            throw new RuntimeException('Unsafe effective test connection.');
        }

        $pdo = $app['db']->connection()->getPdo();
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            throw new RuntimeException('Expected SQLite.');
        }

        // SQLite may initialise its own temp schema during migrations.
        $schemas = $pdo->query('SELECT name, file FROM pragma_database_list')->fetchAll(PDO::FETCH_KEY_PAIR);
        if (! isset($schemas['main']) || array_diff_key($schemas, ['main' => '', 'temp' => ''])
            || array_diff($schemas, [''])) {
            throw new RuntimeException('Unexpected attached or file-backed database.');
        }
    }
}
