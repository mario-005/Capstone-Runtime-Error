<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    private static ?string $testSchema = null;

    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $app['config']->set('database.default', 'pgsql');

        if (self::$testSchema === null) {
            self::$testSchema = 'test_'.bin2hex(random_bytes(8));
            $connection = $app['db']->connection('pgsql');
            $connection->statement('CREATE SCHEMA '.self::$testSchema);
            $pdo = $connection->getPdo();
            $schema = self::$testSchema;

            register_shutdown_function(static function () use ($pdo, $schema): void {
                $pdo->exec('DROP SCHEMA IF EXISTS '.$schema.' CASCADE');
            });
        }

        $app['config']->set('database.connections.pgsql.search_path', self::$testSchema);
        $app['db']->purge('pgsql');

        return $app;
    }
}
