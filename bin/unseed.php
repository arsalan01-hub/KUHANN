<?php

/**
 * Removes the development sample listings created by bin/seed.php.
 * Reference data (countries, categories, brands, permissions, settings) and the
 * documented development accounts are kept.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$pdo = Database::pdo();

$rows = $pdo->query('SELECT id, vehicle_id FROM listings WHERE is_sample = 1')->fetchAll();

if (!$rows) {
    echo "No sample listings found.\n";
    exit(0);
}

$deleteListing = $pdo->prepare('DELETE FROM listings WHERE id = ?');
$deleteVehicle = $pdo->prepare('DELETE FROM vehicles WHERE id = ?');

foreach ($rows as $row) {
    $deleteListing->execute([(int) $row['id']]);
    $deleteVehicle->execute([(int) $row['vehicle_id']]);
}

echo 'Removed ' . count($rows) . " sample listings and their vehicles.\n";
