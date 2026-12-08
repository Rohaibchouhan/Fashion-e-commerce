<?php

namespace Tests\Feature;

require_once __DIR__ . '/../TestCase.php';

use RuntimeException;
use Tests\TestCase;

class DatabaseSafetyGuardTest extends TestCase
{
    public function test_accepts_mysql_8_on_dedicated_test_database(): void
    {
        TestCase::validateDatabaseSafety('mysql', 'fashion_ecommerce_test', '8.0.36');
        $this->assertTrue(true);
    }

    public function test_rejects_sqlite_driver(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('SQLite is strictly prohibited');
        TestCase::validateDatabaseSafety('sqlite', ':memory:');
    }

    public function test_rejects_development_database(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('fashion_ecommerce_test');
        TestCase::validateDatabaseSafety('mysql', 'fashion_ecommerce', '8.0.36');
    }

    public function test_rejects_mariadb_and_mysql_57(): void
    {
        try {
            TestCase::validateDatabaseSafety('mysql', 'fashion_ecommerce_test', '10.4.32-MariaDB');
            $this->fail('Expected MariaDB rejection.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('MariaDB', $e->getMessage());
        }

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('below required 8.0+');
        TestCase::validateDatabaseSafety('mysql', 'fashion_ecommerce_test', '5.7.44');
    }
}
