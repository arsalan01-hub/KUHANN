<?php

/**
 * PHPUnit bootstrap.
 *
 * Points the application at a disposable test database, applies the real
 * migrations, seeds reference data (categories, brands, countries, permissions,
 * settings) and registers the test autoloader. The test suite itself drives the
 * application over HTTP against this database.
 */

declare(strict_types=1);

$basePath = dirname(__DIR__);

$autoload = $basePath . '/vendor/autoload.php';
if (is_file($autoload)) {
    require $autoload;
} else {
    spl_autoload_register(static function (string $class) use ($basePath): void {
        $prefix = 'Kuhann\\Tests\\';
        if (!str_starts_with($class, $prefix)) {
            return;
        }
        $file = $basePath . '/tests/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    });
}

$appDatabase = (string) (getenv('DB_NAME') ?: 'kuhhan');
$testDatabase = (string) (getenv('TEST_DB_NAME') ?: 'kuhhan_test');

if ($testDatabase === $appDatabase) {
    fwrite(STDERR, "Refusing to run the test suite against the application database '{$appDatabase}'.\n");
    fwrite(STDERR, "Set TEST_DB_NAME to a disposable database.\n");
    exit(1);
}

putenv('DB_NAME=' . $testDatabase);

require $basePath . '/app/bootstrap.php';

kuhann_test_ensure_database($testDatabase);

foreach (['bin/migrate.php', 'bin/seed.php'] as $script) {
    $output = [];
    $exitCode = 0;
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($basePath . '/' . $script) . ' 2>&1', $output, $exitCode);

    if ($exitCode !== 0) {
        fwrite(STDERR, "Test bootstrap: {$script} failed (exit {$exitCode}):\n" . implode("\n", $output) . "\n");
        exit(1);
    }
}

/**
 * Creates the test database when the configured user may do so. When the
 * database already exists but creating it is not permitted, it only checks that
 * the application user can connect to it.
 */
function kuhann_test_ensure_database(string $name): void
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
        throw new RuntimeException("Invalid test database name '{$name}'.");
    }

    $host = (string) config('db.host');
    $port = (string) config('db.port');

    $credentials = [[(string) config('db.user'), (string) config('db.pass')]];
    $adminUser = (string) (getenv('TEST_DB_ADMIN_USER') ?: '');
    if ($adminUser !== '') {
        $credentials[] = [$adminUser, (string) (getenv('TEST_DB_ADMIN_PASSWORD') ?: '')];
    }

    $lastError = null;

    foreach ($credentials as [$user, $password]) {
        try {
            $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            return;
        } catch (Throwable $e) {
            $lastError = $e;
        }
    }

    try {
        new PDO(
            sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name),
            (string) config('db.user'),
            (string) config('db.pass'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        return;
    } catch (Throwable $e) {
        throw new RuntimeException(
            "The test database '{$name}' is not reachable. Create it once and grant the application user access:\n" .
            "  CREATE DATABASE {$name};\n" .
            "  GRANT ALL PRIVILEGES ON {$name}.* TO '<app user>'@'%';\n" .
            'Last error: ' . ($lastError?->getMessage() ?? $e->getMessage()),
            0,
            $e
        );
    }
}
