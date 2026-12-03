<?php

declare(strict_types=1);

namespace Kuhann\Tests\Support;

use RuntimeException;

/**
 * Starts the application with PHP's built-in web server, pointed at the test
 * database, once per test run. Every request goes through the real front
 * controller (public/index.php), so routing, sessions, CSRF and uploads behave
 * exactly as they do in the running app.
 */
final class TestServer
{
    private static ?string $baseUrl = null;

    /** @var resource|null */
    private static $process = null;

    private static string $logFile = '';

    public static function start(): string
    {
        if (self::$baseUrl !== null) {
            return self::$baseUrl;
        }

        $basePath = dirname(__DIR__, 2);
        $port = self::pickPort();

        $logFile = tempnam(sys_get_temp_dir(), 'kuhann-test-server-');
        self::$logFile = $logFile === false ? sys_get_temp_dir() . '/kuhann-test-server.log' : $logFile;

        $environment = getenv();
        $environment['DB_NAME'] = (string) getenv('DB_NAME');

        $process = proc_open(
            [
                PHP_BINARY,
                '-d', 'display_errors=1',
                '-d', 'error_reporting=E_ALL',
                '-S', '127.0.0.1:' . $port,
                '-t', $basePath . '/public',
                $basePath . '/public/index.php',
            ],
            [
                0 => ['pipe', 'r'],
                1 => ['file', self::$logFile, 'a'],
                2 => ['file', self::$logFile, 'a'],
            ],
            $pipes,
            $basePath,
            $environment
        );

        if (!is_resource($process)) {
            throw new RuntimeException('Could not start the PHP built-in web server.');
        }

        self::$process = $process;
        self::$baseUrl = 'http://127.0.0.1:' . $port;

        register_shutdown_function(static function (): void {
            self::stop();
        });

        self::waitUntilReady();

        return self::$baseUrl;
    }

    public static function stop(): void
    {
        if (is_resource(self::$process)) {
            proc_terminate(self::$process);
            proc_close(self::$process);
        }
        self::$process = null;
    }

    private static function waitUntilReady(): void
    {
        $deadline = microtime(true) + 20;
        $context = stream_context_create(['http' => ['timeout' => 2, 'ignore_errors' => true]]);

        while (microtime(true) < $deadline) {
            $probe = @file_get_contents(self::$baseUrl . '/health', false, $context);
            if (is_string($probe) && trim($probe) === 'ok') {
                return;
            }
            usleep(100_000);
        }

        throw new RuntimeException(
            'The test server did not become ready on ' . self::$baseUrl . ".\n" . self::logTail()
        );
    }

    private static function pickPort(): int
    {
        $preferred = (int) (getenv('TEST_HTTP_PORT') ?: 8099);

        foreach (array_merge([$preferred], range(8100, 8199)) as $port) {
            $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.1);
            if ($socket === false) {
                return $port;
            }
            fclose($socket);
        }

        throw new RuntimeException('No free TCP port available for the test server.');
    }

    private static function logTail(): string
    {
        if (self::$logFile === '' || !is_file(self::$logFile)) {
            return '';
        }
        return substr((string) file_get_contents(self::$logFile), -2000);
    }
}
