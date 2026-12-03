<?php

/**
 * Admin moderation dashboard: a pending listing appears in the review queue and
 * the administrator can reject it with a reason, which is stored, recorded in
 * the status history and reported to the seller.
 */

declare(strict_types=1);

namespace Kuhann\Tests\Integration;

use Kuhann\Tests\Support\IntegrationTestCase;

final class AdminModerationTest extends IntegrationTestCase
{
    private const PASSWORD = 'Kuhann!Test2026';

    public function testPendingListingIsRejectedWithReason(): void
    {
        $sellerEmail = $this->uniqueEmail('seller');
        $adminEmail = $this->uniqueEmail('admin');
        $sellerId = $this->createSeller($sellerEmail, self::PASSWORD);
        $adminId = $this->createUser('superadmin', $adminEmail, self::PASSWORD);
        $listingId = null;

        try {
            // 1. A seller submits a listing, which lands in the moderation queue.
            $seller = $this->client();
            $this->login($seller, $sellerEmail, self::PASSWORD);
            $token = $seller->get('/dashboard/listings/create')->csrf();
            $listingId = $this->createDraft($seller, $token, $sellerEmail);
            $this->pdo()->prepare("UPDATE listings SET status = 'pending' WHERE id = ?")->execute([$listingId]);
            $title = (string) $this->listingRow($listingId)['title'];

            // 2. The admin dashboard and the pending queue list the listing.
            $admin = $this->client();
            $this->login($admin, $adminEmail, self::PASSWORD);

            $dashboard = $admin->get('/admin');
            $this->assertSame(200, $dashboard->status(), $this->describe($dashboard));
            $this->assertStringContainsString($title, $dashboard->body(), 'The dashboard should list the pending listing.');

            $queue = $admin->get('/admin/listings?status=pending');
            $this->assertSame(200, $queue->status(), $this->describe($queue));
            $this->assertStringContainsString($title, $queue->body(), 'The pending queue should list the listing.');

            // 3. The review page offers the approve and reject actions.
            $review = $admin->get('/admin/listings/' . $listingId);
            $this->assertSame(200, $review->status(), $this->describe($review));
            $this->assertStringContainsString('value="approve"', $review->body());
            $this->assertStringContainsString('value="reject"', $review->body());

            // 4. Rejecting with a reason updates the listing, history and seller notification.
            $reason = 'Photos do not show the number plate clearly.';
            $reject = $admin->post('/admin/listings/' . $listingId . '/action', [
                '_token' => $review->csrf(),
                'action' => 'reject',
                'reason' => $reason,
            ]);
            $this->assertSame(302, $reject->status(), $this->describe($reject));

            $rejected = $this->listingRow($listingId);
            $this->assertSame('rejected', $rejected['status']);
            $this->assertSame($reason, $rejected['rejection_reason']);
            $this->assertStatusHistory($listingId, 'pending', 'rejected');

            $stmt = $this->pdo()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND title = ?');
            $stmt->execute([$sellerId, 'Listing rejected']);
            $this->assertSame(1, (int) $stmt->fetchColumn(), 'The seller should be notified about the rejection.');

            // 5. The rejected listing is no longer in the pending queue.
            $queueAfter = $admin->get('/admin/listings?status=pending');
            $this->assertStringNotContainsString($title, $queueAfter->body());
        } finally {
            if ($listingId !== null) {
                $this->cleanupListing($listingId);
            }
            $this->cleanupUser($sellerId);
            $this->cleanupUser($adminId);
        }
    }
}
