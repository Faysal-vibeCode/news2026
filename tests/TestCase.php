<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $config = $app['config'];
        $mysql = $config->get('database.connections.mysql');

        if (! $app->environment('testing')
            || $config->get('database.default') !== 'mysql'
            || ($mysql['host'] ?? null) !== '127.0.0.1'
            || (int) ($mysql['port'] ?? 0) !== 3307
            || ($mysql['database'] ?? null) !== 'news_app_test'
            || ! empty($mysql['url'])) {
            throw new RuntimeException('Application tests require the isolated MySQL test database.');
        }

        return $app;
    }
}
