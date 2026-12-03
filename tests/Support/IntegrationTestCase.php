<?php

declare(strict_types=1);

namespace Kuhann\Tests\Support;

use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Shared helpers for integration tests: an HTTP client bound to the test
 * server, direct database access for assertions, and cleanup of the records a
 * test created.
 */
abstract class IntegrationTestCase extends TestCase
{
    protected function client(): HttpClient
    {
        return new HttpClient(TestServer::start());
    }

    protected function pdo(): PDO
    {
        return \db();
    }

    protected function uniqueEmail(string $prefix): string
    {
        return $prefix . '-' . bin2hex(random_bytes(4)) . '@kuhann.test';
    }

    protected function firstId(string $table): int
    {
        $id = (int) $this->pdo()->query("SELECT id FROM {$table} ORDER BY id LIMIT 1")->fetchColumn();
        if ($id <= 0) {
            throw new RuntimeException("No rows in '{$table}'. Reference data is missing — run bin/seed.php.");
        }

        return $id;
    }

    protected function createUser(string $role, string $email, string $password, ?int $countryId = null): int
    {
        $stmt = $this->pdo()->prepare(
            "INSERT INTO users (email, password_hash, full_name, phone, role, status, country_id, city)
             VALUES (?, ?, ?, ?, ?, 'active', ?, ?)"
        );
        $stmt->execute([
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            'PHPUnit ' . ucfirst($role),
            '+49 40 0000000',
            $role,
            $countryId,
            'Hamburg',
        ]);

        return (int) $this->pdo()->lastInsertId();
    }

    protected function createSeller(string $email, string $password, string $company = 'KUHANN Test Trucks GmbH'): int
    {
        $userId = $this->createUser('seller', $email, $password, $this->firstId('countries'));

        $stmt = $this->pdo()->prepare(
            "INSERT INTO sellers (user_id, company_name, seller_type, verification_status)
             VALUES (?, ?, 'dealer', 'pending')"
        );
        $stmt->execute([$userId, $company]);

        return $userId;
    }

    protected function login(HttpClient $client, string $email, string $password): void
    {
        $token = $client->get('/login')->csrf();
        $response = $client->post('/login', [
            '_token' => $token,
            'email' => $email,
            'password' => $password,
        ]);

        $this->assertSame(302, $response->status(), $this->describe($response));
    }

    /**
     * @return array<string, mixed>
     */
    protected function listingRow(int $listingId): array
    {
        $stmt = $this->pdo()->prepare('SELECT * FROM listings WHERE id = ?');
        $stmt->execute([$listingId]);
        $row = $stmt->fetch();

        $this->assertIsArray($row, "Listing {$listingId} does not exist.");

        return $row;
    }

    protected function assertStatusHistory(int $listingId, ?string $from, string $to): void
    {
        $stmt = $this->pdo()->prepare(
            'SELECT from_status, to_status FROM listing_status_history WHERE listing_id = ? ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([$listingId]);
        $row = $stmt->fetch();

        $this->assertIsArray($row, "No status history was recorded for listing {$listingId}.");
        $this->assertSame($to, $row['to_status']);
        if ($from !== null) {
            $this->assertSame($from, $row['from_status']);
        }
    }

    /**
     * @return array<string, string>
     */
    protected function draftPayload(string $token, string $title, string $email): array
    {
        return [
            '_token' => $token,
            'title' => $title,
            'category_id' => (string) $this->firstId('categories'),
            'brand_id' => (string) $this->firstId('brands'),
            'model_id' => '',
            'production_year' => '2021',
            'vehicle_condition' => 'used',
            'mileage' => '480000',
            'power_hp' => '500',
            'power_kw' => '368',
            'engine_capacity' => '12777',
            'fuel_type' => 'diesel',
            'gearbox' => 'automatic',
            'gears' => '12',
            'euro_class' => 'Euro 6',
            'axles' => '3',
            'axle_configuration' => '6x2',
            'cab_type' => 'Sleeper Cab',
            'body_type' => 'Tractor unit',
            'price' => '89500',
            'currency' => 'EUR',
            'price_negotiable' => '1',
            'description' => 'Well maintained tractor unit with full service history and complete export documents.',
            'notes' => 'Available for inspection in Hamburg.',
            'country_id' => (string) $this->firstId('countries'),
            'city' => 'Hamburg',
            'contact_name' => 'KUHANN Test Seller',
            'contact_phone' => '+49 40 1234567',
            'contact_email' => $email,
        ];
    }

    protected function createDraft(HttpClient $client, string $token, string $email): int
    {
        $title = 'KUHANN draft ' . bin2hex(random_bytes(3));
        $response = $client->post('/dashboard/listings', $this->draftPayload($token, $title, $email));

        $this->assertSame(302, $response->status(), $this->describe($response));
        $this->assertMatchesRegularExpression(
            '#^/dashboard/listings/(\d+)/edit$#',
            (string) $response->location(),
            $this->describe($response)
        );

        return (int) preg_replace('#^/dashboard/listings/(\d+)/edit$#', '$1', (string) $response->location());
    }

    protected function cleanupListing(int $listingId): void
    {
        $stmt = $this->pdo()->prepare('SELECT vehicle_id FROM listings WHERE id = ?');
        $stmt->execute([$listingId]);
        $vehicleId = $stmt->fetchColumn();

        $stmt = $this->pdo()->prepare('SELECT file_path FROM vehicle_images WHERE listing_id = ?');
        $stmt->execute([$listingId]);
        $paths = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $this->pdo()->prepare('DELETE FROM audit_logs WHERE entity_type = ? AND entity_id = ?')
            ->execute(['listing', $listingId]);
        $this->pdo()->prepare('DELETE FROM listings WHERE id = ?')->execute([$listingId]);

        if ($vehicleId !== false && $vehicleId !== null) {
            $this->pdo()->prepare('DELETE FROM vehicles WHERE id = ?')->execute([(int) $vehicleId]);
        }

        foreach ($paths as $path) {
            $file = \PUBLIC_PATH . (string) $path;
            if (is_file($file)) {
                @unlink($file);
            }
        }

        $dir = \PUBLIC_PATH . '/uploads/listings/' . $listingId;
        foreach (is_dir($dir) ? (array) glob($dir . '/*') : [] as $file) {
            if (is_string($file) && is_file($file)) {
                @unlink($file);
            }
        }
        if (is_dir($dir)) {
            @rmdir($dir);
        }
    }

    protected function cleanupUser(int $userId): void
    {
        $this->pdo()->prepare('DELETE FROM audit_logs WHERE user_id = ?')->execute([$userId]);
        $this->pdo()->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
    }

    protected function describe(HttpClient $response): string
    {
        $text = strip_tags($response->body());

        return 'status=' . $response->status()
            . ' location=' . (string) $response->location()
            . ' body=' . substr(trim((string) preg_replace('/\s+/', ' ', $text)), 0, 600);
    }
}
