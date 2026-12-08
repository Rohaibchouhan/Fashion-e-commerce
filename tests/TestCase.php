<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

abstract class TestCase extends BaseTestCase
{
    protected static bool $dbSafetyVerified = false;

    /**
     * Hook called by RefreshDatabase before any migration or database refresh occurs.
     */
    protected function beforeRefreshingDatabase(): void
    {
        $this->enforceStrictMysqlSafetyGuard();
    }

    /**
     * Strict database safety guard:
     * 1. Aborts testing immediately if connection driver is not 'mysql' (SQLite strictly prohibited).
     * 2. Aborts testing immediately if selected database is not 'fashion_ecommerce_test'.
     * 3. Aborts testing immediately if connected server is MariaDB or MySQL < 8.0.
     */
    protected function enforceStrictMysqlSafetyGuard(): void
    {
        try {
            $connection = DB::connection();
            $driver = (string) $connection->getDriverName();

            $rows = $connection->select('SELECT DATABASE() AS current_db, VERSION() AS db_version');
            if (empty($rows)) {
                throw new RuntimeException('CRITICAL DATABASE SAFETY VIOLATION: Unable to query MySQL version and database.');
            }

            $currentDb = (string) ($rows[0]->current_db ?? '');
            $dbVersion = (string) ($rows[0]->db_version ?? '');

            self::validateDatabaseSafety($driver, $currentDb, $dbVersion);
            self::$dbSafetyVerified = true;
        } catch (RuntimeException $re) {
            throw $re;
        } catch (Throwable $e) {
            throw new RuntimeException(
                "CRITICAL DATABASE BLOCKED: Dedicated MySQL 8.0+ test database 'fashion_ecommerce_test' is unavailable on 127.0.0.1:3306. " .
                'Error: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }

    /**
     * Pure validation logic used for pre-flight assertions and regression testing.
     */
    public static function validateDatabaseSafety(string $driver, string $databaseName, ?string $version = null): void
    {
        $driverLower = strtolower(trim($driver));

        if ($driverLower !== 'mysql') {
            throw new RuntimeException(
                "CRITICAL DATABASE SAFETY VIOLATION: Tests must run on MySQL 8.0+ only. Current driver is '{$driver}'. SQLite is strictly prohibited."
            );
        }

        if (trim($databaseName) !== 'fashion_ecommerce_test') {
            throw new RuntimeException(
                "CRITICAL DATABASE SAFETY VIOLATION: Tests must run ONLY against dedicated test database 'fashion_ecommerce_test'. " .
                "Current active database is '{$databaseName}'."
            );
        }

        if ($version !== null && $version !== '') {
            if (stripos($version, 'mariadb') !== false) {
                throw new RuntimeException(
                    "CRITICAL DATABASE SAFETY VIOLATION: MariaDB ('{$version}') is not supported; MySQL 8.0+ is required."
                );
            }

            if (preg_match('/^(\d+\.\d+)/', trim($version), $matches) && version_compare($matches[1], '8.0', '<')) {
                throw new RuntimeException(
                    "CRITICAL DATABASE SAFETY VIOLATION: MySQL version '{$version}' is below required 8.0+."
                );
            }
        }
    }
}
