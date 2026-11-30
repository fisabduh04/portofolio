<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;

abstract class AccountDatabaseTestCase extends BaseTestCase
{
    private static bool $schemaPrepared = false;

    protected bool $useAccountTransactions = true;

    protected function setUpTraits(): array
    {
        $database = 'portofolio_testing';
        $connection = DB::connection('mysql')->getConfig();
        if (! $this->app->environment('testing') || $connection['database'] === $database
            || ! in_array($connection['host'], ['localhost', '127.0.0.1', '::1'], true)) {
            throw new LogicException('Tes akun hanya boleh memakai database lokal khusus portofolio_testing.');
        }
        config(['database.connections.account_test_admin' => array_replace($connection, ['database' => null, 'url' => null])]);
        $admin = DB::connection('account_test_admin');
        if ((int) $admin->selectOne("SELECT GET_LOCK('portofolio_account_tests', 0) AS acquired")->acquired !== 1) {
            throw new LogicException('Database tes sedang digunakan proses lain.');
        }
        $release = fn () => $admin->selectOne("SELECT RELEASE_LOCK('portofolio_account_tests')");
        try {
            $admin->statement('CREATE DATABASE IF NOT EXISTS `portofolio_testing`');
            config(['database.default' => 'mysql', 'database.connections.mysql' => array_replace($connection, ['database' => $database, 'url' => null])]);
            DB::purge('mysql');
            Schema::clearResolvedInstance('db.schema');
            $testing = DB::connection('mysql');
            if ($testing->selectOne('SELECT DATABASE() AS name')->name !== $database) {
                throw new LogicException('Koneksi tes tidak mengarah ke database pengujian.');
            }
            $tables = $testing->getSchemaBuilder()->getTableListing($database, false);
            if ($tables === []) {
                $testing->statement('CREATE TABLE `_account_testing_guard` (`purpose` VARCHAR(100) NOT NULL)');
                $testing->table('_account_testing_guard')->insert(['purpose' => 'portofolio-local-account-tests-v1']);
            } elseif (! $testing->getSchemaBuilder()->hasTable('_account_testing_guard')
                || $testing->table('_account_testing_guard')->value('purpose') !== 'portofolio-local-account-tests-v1') {
                throw new LogicException('Database portofolio_testing bukan database milik tes akun ini.');
            }
            if (! self::$schemaPrepared) {
                $this->artisan('migrate', ['--database' => 'mysql', '--no-interaction' => true])->assertExitCode(0);
                $schema = $testing->getSchemaBuilder();
                $schema->withoutForeignKeyConstraints(function () use ($schema, $testing, $database): void {
                    foreach ($schema->getTableListing($database, false) as $table) {
                        if (! in_array($table, ['migrations', '_account_testing_guard'], true)) {
                            $testing->table($table)->truncate();
                        }
                    }
                });
                self::$schemaPrepared = true;
            }
            if ($this->useAccountTransactions) {
                $testing->beginTransaction();
            }
            $this->beforeApplicationDestroyed(function () use ($testing, $release, $database): void {
                try {
                    while ($testing->transactionLevel() > 0) {
                        $testing->rollBack();
                    }
                    if (! $this->useAccountTransactions) {
                        $schema = $testing->getSchemaBuilder();
                        $schema->withoutForeignKeyConstraints(function () use ($schema, $testing, $database): void {
                            foreach ($schema->getTableListing($database, false) as $table) {
                                if (! in_array($table, ['migrations', '_account_testing_guard'], true)) {
                                    $testing->table($table)->delete();
                                }
                            }
                        });
                    }
                } finally {
                    $release();
                }
            });

            return parent::setUpTraits();
        } catch (\Throwable $exception) {
            $release();
            throw $exception;
        }
    }
}
