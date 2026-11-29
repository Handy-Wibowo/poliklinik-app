<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use PHPUnit\Framework\AssertionFailedError;

abstract class TestCase extends BaseTestCase
{
    /**
     * Env var dari sistem (mis. APP_ENV=local, DB_CONNECTION=mysql) mengalahkan
     * phpunit.xml, sehingga test bisa:
     * 1) berjalan sebagai environment 'local' -> CSRF tidak di-bypass, dan
     * 2) memakai MySQL lokal -> RefreshDatabase menghapus data asli.
     *
     * Karena itu env dipaksa di sini sebelum aplikasi boot.
     */
    protected function setUp(): void
    {
        $this->forceTestingEnvironment();

        parent::setUp();

        $this->assertDatabaseIsIsolated();
    }

    /**
     * Paksa env testing pada $_ENV, $_SERVER, dan putenv().
     */
    private function forceTestingEnvironment(): void
    {
        $forced = [
            'APP_ENV' => 'testing',
            'APP_DEBUG' => 'true',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => ':memory:',
            'DB_URL' => '',
            'SESSION_DRIVER' => 'array',
            'CACHE_STORE' => 'array',
            'QUEUE_CONNECTION' => 'sync',
            'MAIL_MAILER' => 'array',
        ];

        foreach ($forced as $key => $value) {
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            putenv("{$key}={$value}");
        }
    }

    /**
     * Pastikan test hanya menyentuh sqlite in-memory, bukan MySQL lokal.
     */
    private function assertDatabaseIsIsolated(): void
    {
        if (config('database.default') !== 'sqlite') {
            throw new AssertionFailedError(
                'Tes diblokir: connection default bukan sqlite. Database lokal tidak boleh tersentuh.'
            );
        }

        if (config('database.connections.sqlite.database') !== ':memory:') {
            throw new AssertionFailedError(
                'Tes diblokir: sqlite harus memakai :memory:, bukan file database.'
            );
        }
    }
}
