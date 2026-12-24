<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        // Penghadang: ujian hanya boleh berjalan pada pangkalan data docuchat_test.
        $default = $app['config']->get('database.default');
        $url = (string) $app['config']->get('database.connections.pgsql_testing.url');
        $database = ltrim((string) parse_url($url, PHP_URL_PATH), '/');

        if ($default !== 'pgsql_testing' || $database !== 'docuchat_test') {
            throw new RuntimeException('Ujian dihentikan: sambungan mesti pgsql_testing dengan pangkalan data docuchat_test.');
        }

        return $app;
    }
}
