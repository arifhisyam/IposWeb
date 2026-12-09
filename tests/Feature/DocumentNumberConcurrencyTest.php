<?php

namespace Tests\Feature;

use Database\Seeders\NumberFormatSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use PDO;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class DocumentNumberConcurrencyTest extends TestCase
{
    public function test_parallel_processes_on_mysql_do_not_produce_duplicate_document_numbers(): void
    {
        $host = env('TEST_MYSQL_HOST', '127.0.0.1');
        $port = env('TEST_MYSQL_PORT', '3306');
        $database = env('TEST_MYSQL_DATABASE', 'iposweb_test');
        $username = env('TEST_MYSQL_USERNAME', 'root');
        $password = env('TEST_MYSQL_PASSWORD', '');

        $pdo = new PDO(
            "mysql:host={$host};port={$port};charset=utf8mb4",
            $username,
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        // Configure dedicated MySQL test connection without touching dev database
        Config::set('database.connections.mysql_test', array_merge(
            Config::get('database.connections.mysql'),
            [
                'host' => $host,
                'port' => $port,
                'database' => $database,
                'username' => $username,
                'password' => $password,
            ]
        ));

        DB::purge('mysql_test');

        $originalDefault = Config::get('database.default');
        Config::set('database.default', 'mysql_test');

        try {
            Artisan::call('migrate:fresh', [
                '--database' => 'mysql_test',
                '--force' => true,
            ]);

            (new NumberFormatSeeder)->run();
        } finally {
            Config::set('database.default', $originalDefault);
        }

        $workerCount = 8;
        $numbersPerWorker = 5;
        $totalExpected = $workerCount * $numbersPerWorker;
        $barrier = sprintf('%.6f', microtime(true) + 0.6);
        $fixedDate = '2026-12-09T10:30:00+07:00';
        $workerScript = base_path('tests/Fixtures/concurrent_number_worker.php');

        $envOverrides = [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => (string) $host,
            'DB_PORT' => (string) $port,
            'DB_DATABASE' => (string) $database,
            'DB_USERNAME' => (string) $username,
            'DB_PASSWORD' => (string) $password,
        ];

        /** @var list<Process> $processes */
        $processes = [];
        for ($i = 0; $i < $workerCount; $i++) {
            $process = new Process(
                command: [
                    PHP_BINARY,
                    $workerScript,
                    'pos_sale',
                    (string) $numbersPerWorker,
                    $barrier,
                    $fixedDate,
                ],
                cwd: base_path(),
                env: $envOverrides,
                timeout: 30,
            );
            $process->start();
            $processes[] = $process;
        }

        $allNumbers = [];
        foreach ($processes as $index => $process) {
            $process->wait();

            $this->assertTrue(
                $process->isSuccessful(),
                "Worker #{$index} gagal (exit {$process->getExitCode()}): {$process->getErrorOutput()} | {$process->getOutput()}"
            );

            $decoded = json_decode($process->getOutput(), true);
            $this->assertIsArray($decoded, "Output worker #{$index} tidak valid: {$process->getOutput()}");
            $this->assertCount($numbersPerWorker, $decoded);

            foreach ($decoded as $number) {
                $allNumbers[] = $number;
            }
        }

        $this->assertCount($totalExpected, $allNumbers);
        $this->assertCount(
            $totalExpected,
            array_unique($allNumbers),
            'Nomor dokumen duplikat terdeteksi saat proses paralel: '.implode(', ', $allNumbers)
        );

        sort($allNumbers);
        $expectedSequence = [];
        for ($seq = 1; $seq <= $totalExpected; $seq++) {
            $expectedSequence[] = sprintf('POS/20261209/%04d', $seq);
        }

        $this->assertSame($expectedSequence, $allNumbers);

        $lastNumber = DB::connection('mysql_test')
            ->table('number_format_sequences')
            ->where('period_key', '2026-12-09')
            ->value('last_number');

        $this->assertSame($totalExpected, (int) $lastNumber);
    }
}
