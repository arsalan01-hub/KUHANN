<?php
declare(strict_types=1);

namespace Kuhann\Tests\Integration;

use Kuhann\Tests\Support\HttpClient;
use Kuhann\Tests\Support\IntegrationTestCase;

/**
 * Drives the real listing lifecycle through the application's own HTTP
 * endpoints: seller login, draft creation, photo upload, submission for review,
 * admin moderation and public visibility of the approved listing.
 */
final class ListingLifecycleTest extends IntegrationTestCase
{
    private const PASSWORD = 'Kuhann!Test2026';

    public function testDraftCreationImageUploadSubmitAndAdminApproval(): void
    {
        $sellerEmail = $this->uniqueEmail('seller');
        $adminEmail = $this->uniqueEmail('admin');
        $sellerId = $this->createSeller($sellerEmail, self::PASSWORD);
        $adminId = $this->createUser('superadmin', $adminEmail, self::PASSWORD);
        $listingId = null;

        try {
            // 1. The seller signs in and opens the "create listing" form.
            $seller = $this->client();
            $this->login($seller, $sellerEmail, self::PASSWORD);

            $form = $seller->get('/dashboard/listings/create');
            $this->assertSame(200, $form->status(), $this->describe($form));
            $token = $form->csrf();

            // 2. Draft creation stores a vehicle + draft listing.
            $title = 'KUHANN lifecycle ' . bin2hex(random_bytes(3));
            $draft = $seller->post('/dashboard/listings', $this->draftPayload($token, $title, $sellerEmail));

            $this->assertSame(302, $draft->status(), $this->describe($draft));
            $this->assertMatchesRegularExpression(
                '#^/dashboard/listings/(\d+)/edit$#',
                (string) $draft->location(),
                $this->describe($draft)
            );
            $listingId = (int) preg_replace('#^/dashboard/listings/(\d+)/edit$#', '$1', (string) $draft->location());

            $draftRow = $this->listingRow($listingId);
            $this->assertSame('draft', $draftRow['status']);
            $this->assertSame($sellerId, (int) $draftRow['seller_id']);
            $this->assertSame($title, $draftRow['title']);
            $this->assertSame('Hamburg', $draftRow['city']);
            $this->assertSame(1, (int) $draftRow['price_negotiable']);
            $this->assertStatusHistory($listingId, null, 'draft');

            // 3. The seller uploads the first photo; it becomes the primary image.
            $editForm = $seller->get('/dashboard/listings/' . $listingId . '/edit');
            $this->assertSame(200, $editForm->status(), $this->describe($editForm));
            $token = $editForm->csrf();

            $upload = $seller->postMultipart(
                '/dashboard/listings/' . $listingId . '/images',
                ['_token' => $token],
                [[
                    'field' => 'images[]',
                    'path' => dirname(__DIR__) . '/fixtures/vehicle.png',
                    'type' => 'image/png',
                    'name' => 'vehicle.png',
                ]]
            );
            $this->assertSame(302, $upload->status(), $this->describe($upload));

            $stmt = $this->pdo()->prepare('SELECT * FROM vehicle_images WHERE listing_id = ?');
            $stmt->execute([$listingId]);
            $image = $stmt->fetch();
            $this->assertIsArray($image, 'The uploaded photo was not stored.');
            $this->assertSame(1, (int) $image['is_primary'], 'The first photo should become the primary photo.');
            $this->assertStringStartsWith('/uploads/listings/' . $listingId . '/', (string) $image['file_path']);
            $this->assertFileExists(\PUBLIC_PATH . $image['file_path']);

            $afterUpload = $seller->get('/dashboard/listings/' . $listingId . '/edit');
            $this->assertStringContainsString((string) $image['file_path'], $afterUpload->body());

            // 4. Submitting the listing moves it to "pending".
            $submit = $seller->post('/dashboard/listings/' . $listingId . '/submit', ['_token' => $token]);
            $this->assertSame(302, $submit->status(), $this->describe($submit));
            $this->assertSame('pending', $this->listingRow($listingId)['status']);
            $this->assertStatusHistory($listingId, 'draft', 'pending');

            // 5. An administrator reviews and approves the listing.
            $admin = $this->client();
            $this->login($admin, $adminEmail, self::PASSWORD);

            $moderation = $admin->get('/admin/listings/' . $listingId);
            $this->assertSame(200, $moderation->status(), $this->describe($moderation));
            $this->assertStringContainsString($title, $moderation->body());

            $approve = $admin->post('/admin/listings/' . $listingId . '/action', [
                '_token' => $moderation->csrf(),
                'action' => 'approve',
            ]);
            $this->assertSame(302, $approve->status(), $this->describe($approve));

            $published = $this->listingRow($listingId);
            $this->assertSame('published', $published['status']);
            $this->assertNotNull($published['published_at']);
            $this->assertStatusHistory($listingId, 'pending', 'published');

            $stmt = $this->pdo()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND title = ?');
            $stmt->execute([$sellerId, 'Listing approved']);
            $this->assertSame(1, (int) $stmt->fetchColumn(), 'The seller should be notified about the approval.');

            // 6. The approved listing is visible on the public site with its photo.
            $visitor = $this->client();

            $detail = $visitor->get('/vehicle/' . $listingId . '-' . $published['slug']);
            $this->assertSame(200, $detail->status(), $this->describe($detail));
            $this->assertStringContainsString($title, $detail->body());
            $this->assertStringContainsString((string) $image['file_path'], $detail->body());

            $catalogue = $visitor->get('/trucks');
            $this->assertSame(200, $catalogue->status(), $this->describe($catalogue));
            $this->assertStringContainsString($title, $catalogue->body());
        } finally {
            if ($listingId !== null) {
                $this->cleanupListing($listingId);
            }
            $this->cleanupUser($sellerId);
            $this->cleanupUser($adminId);
        }
    }

    public function testSubmitWithoutPhotoKeepsTheListingInDraft(): void
    {
        $sellerEmail = $this->uniqueEmail('seller');
        $sellerId = $this->createSeller($sellerEmail, self::PASSWORD);
        $listingId = null;

        try {
            $seller = $this->client();
            $this->login($seller, $sellerEmail, self::PASSWORD);

            $token = $seller->get('/dashboard/listings/create')->csrf();
            $listingId = $this->createDraft($seller, $token, $sellerEmail);

            $submit = $seller->post('/dashboard/listings/' . $listingId . '/submit', ['_token' => $token]);
            $this->assertSame(302, $submit->status(), $this->describe($submit));
            $this->assertSame('draft', $this->listingRow($listingId)['status']);

            $page = $seller->get('/dashboard/listings/' . $listingId . '/edit');
            $this->assertStringContainsString('Add at least one photo before submitting.', $page->body());
        } finally {
            if ($listingId !== null) {
                $this->cleanupListing($listingId);
            }
            $this->cleanupUser($sellerId);
        }
    }

    public function testSellerCannotApproveListings(): void
    {
        $sellerEmail = $this->uniqueEmail('seller');
        $sellerId = $this->createSeller($sellerEmail, self::PASSWORD);
        $listingId = null;

        try {
            $seller = $this->client();
            $this->login($seller, $sellerEmail, self::PASSWORD);

            $token = $seller->get('/dashboard/listings/create')->csrf();
            $listingId = $this->createDraft($seller, $token, $sellerEmail);

            $this->pdo()->prepare("UPDATE listings SET status = 'pending' WHERE id = ?")->execute([$listingId]);

            $attempt = $seller->post('/admin/listings/' . $listingId . '/action', [
                '_token' => $token,
                'action' => 'approve',
            ]);
            $this->assertSame(403, $attempt->status(), $this->describe($attempt));
            $this->assertSame('pending', $this->listingRow($listingId)['status']);
        } finally {
            if ($listingId !== null) {
                $this->cleanupListing($listingId);
            }
            $this->cleanupUser($sellerId);
        }
    }

    /**
     * @return array<string, string>
     */
    private function draftPayload(string $token, string $title, string $email): array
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

    private function createDraft(HttpClient $client, string $token, string $email): int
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
}
