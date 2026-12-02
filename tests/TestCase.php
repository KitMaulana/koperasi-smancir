<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * PENGAMAN: test memakai RefreshDatabase (migrate:fresh). Bila konfigurasi ter-cache
     * (`php artisan optimize` / `config:cache`), phpunit.xml diabaikan dan test bisa MENGHAPUS
     * database koperasi yang berisi data asli. Hentikan sebelum ada query.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $conn = (string) $app['config']->get('database.default');
        $db = (string) $app['config']->get("database.connections.{$conn}.database");
        if ($app->configurationIsCached() || $conn !== 'sqlite' || $db !== ':memory:') {
            throw new \RuntimeException(
                "Test dihentikan demi keamanan data: koneksi '{$conn}' / '{$db}' bukan SQLite :memory:. "
                . 'Jalankan `php artisan optimize:clear` lalu ulangi.'
            );
        }

        return $app;
    }
}
