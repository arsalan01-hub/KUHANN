<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$attempts = 0;
while (true) {
    try {
        $pdo = Database::pdo();
        break;
    } catch (Throwable $e) {
        $attempts++;
        if ($attempts > 45) {
            fwrite(STDERR, "Database is not reachable: " . $e->getMessage() . "\n");
            exit(1);
        }
        sleep(2);
    }
}

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        version VARCHAR(190) NOT NULL,
        applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (version)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

$files = glob(BASE_PATH . '/database/migrations/*.sql') ?: [];
sort($files);

foreach ($files as $file) {
    $version = basename($file);

    $stmt = $pdo->prepare('SELECT 1 FROM schema_migrations WHERE version = ?');
    $stmt->execute([$version]);
    if ($stmt->fetchColumn()) {
        echo "skip {$version}\n";
        continue;
    }

    $sql = file_get_contents($file);
    if ($sql === false || trim($sql) === '') {
        fwrite(STDERR, "Migration {$version} is empty\n");
        exit(1);
    }

    try {
        $pdo->exec($sql);
        $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (?)')->execute([$version]);
        echo "applied {$version}\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "FAILED {$version}: " . $e->getMessage() . "\n");
        exit(1);
    }
}

echo "Migrations complete\n";
