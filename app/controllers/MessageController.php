<?php

declare(strict_types=1);

final class MessageController
{
    public function index(): void
    {
        $user = require_login();

        $stmt = db()->prepare(
            'SELECT c.*, l.title AS listing_title, l.slug AS listing_slug, l.id AS listing_id,
                    ub.full_name AS buyer_name, us.full_name AS seller_name,
                    sb.company_name AS buyer_company, ss.company_name AS seller_company,
                    (SELECT body FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_message,
                    (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.is_read = 0 AND m.sender_id <> ?) AS unread
             FROM conversations c
             JOIN listings l ON l.id = c.listing_id
             JOIN users ub ON ub.id = c.buyer_id
             JOIN users us ON us.id = c.seller_id
             LEFT JOIN sellers sb ON sb.user_id = c.buyer_id
             LEFT JOIN sellers ss ON ss.user_id = c.seller_id
             WHERE c.buyer_id = ? OR c.seller_id = ?
             ORDER BY COALESCE(c.last_message_at, c.created_at) DESC'
        );
        $stmt->execute([(int) $user['id'], (int) $user['id'], (int) $user['id']]);
        $conversations = $stmt->fetchAll();

        foreach ($conversations as &$conversation) {
            $isBuyer = (int) $conversation['buyer_id'] === (int) $user['id'];
            $conversation['other_name'] = $isBuyer
                ? ($conversation['seller_company'] ?: $conversation['seller_name'])
                : ($conversation['buyer_company'] ?: $conversation['buyer_name']);
            $conversation['role'] = $isBuyer ? 'Buyer' : 'Seller';
        }
        unset($conversation);

        view('messages/index', [
            'pageTitle' => 'Messages — KUHANN',
            'canonical' => absolute_url('/messages'),
            'conversations' => $conversations,
        ]);
    }

    public function show(string $id): void
    {
        $user = require_login();
        $conversation = $this->findConversation((int) $id);

        if (!$conversation) {
            abort(404);
        }
        $this->authorize($conversation, $user);

        $stmt = db()->prepare('UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_id <> ?');
        $stmt->execute([(int) $conversation['id'], (int) $user['id']]);

        $stmt = db()->prepare(
            'SELECT m.*, u.full_name AS sender_name
             FROM messages m JOIN users u ON u.id = m.sender_id
             WHERE m.conversation_id = ? AND m.deleted_at IS NULL
             ORDER BY m.created_at ASC, m.id ASC'
        );
        $stmt->execute([(int) $conversation['id']]);
        $messages = $stmt->fetchAll();

        $isBuyer = (int) $conversation['buyer_id'] === (int) $user['id'];

        view('messages/show', [
            'pageTitle' => 'Conversation — KUHANN',
            'canonical' => absolute_url('/messages/' . $conversation['id']),
            'conversation' => $conversation,
            'messages' => $messages,
            'isBuyer' => $isBuyer,
            'otherName' => $isBuyer
                ? ($conversation['seller_company'] ?: $conversation['seller_name'])
                : ($conversation['buyer_company'] ?: $conversation['buyer_name']),
        ]);
    }

    public function start(): void
    {
        $user = require_login();
        $listingId = (int) input('listing_id', 0);
        $listing = $listingId ? ListingRepository::findPublished($listingId) : null;

        if (!$listing) {
            flash('error', 'That vehicle is no longer available.');
            redirect('/trucks');
        }
        if ((int) $listing['seller_id'] === (int) $user['id']) {
            flash('error', 'You cannot message yourself about your own listing.');
            back();
        }

        $body = trim((string) input('message'));
        if (mb_strlen($body) < 2) {
            flash('error', 'Write a short message first.');
            redirect('/vehicle/' . $listing['id'] . '-' . $listing['slug'] . '#contact');
        }

        // spam guard: 20 messages per hour per account
        $stmt = db()->prepare('SELECT COUNT(*) FROM messages WHERE sender_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)');
        $stmt->execute([(int) $user['id']]);
        if ((int) $stmt->fetchColumn() >= 20) {
            flash('error', 'You have sent many messages in the last hour. Please wait before sending more.');
            back();
        }

        $pdo = db();
        $stmt = $pdo->prepare('SELECT id FROM conversations WHERE listing_id = ? AND buyer_id = ? LIMIT 1');
        $stmt->execute([(int) $listing['id'], (int) $user['id']]);
        $conversationId = (int) $stmt->fetchColumn();

        if (!$conversationId) {
            $stmt = $pdo->prepare('INSERT INTO conversations (listing_id, buyer_id, seller_id, last_message_at) VALUES (?, ?, ?, NOW())');
            $stmt->execute([(int) $listing['id'], (int) $user['id'], (int) $listing['seller_id']]);
            $conversationId = (int) $pdo->lastInsertId();
        }

        $stmt = $pdo->prepare('INSERT INTO messages (conversation_id, sender_id, body) VALUES (?, ?, ?)');
        $stmt->execute([$conversationId, (int) $user['id'], mb_substr($body, 0, 4000)]);

        $stmt = $pdo->prepare('UPDATE conversations SET last_message_at = NOW() WHERE id = ?');
        $stmt->execute([$conversationId]);

        notify(
            (int) $listing['seller_id'],
            'message',
            'New message about ' . $listing['title'],
            $user['full_name'] . ' started a conversation.',
            '/messages/' . $conversationId
        );

        flash('success', 'Message sent to the seller.');
        redirect('/messages/' . $conversationId);
    }

    public function send(string $id): void
    {
        $user = require_login();
        $conversation = $this->findConversation((int) $id);

        if (!$conversation) {
            abort(404);
        }
        $this->authorize($conversation, $user);

        $body = trim((string) input('body'));
        if ($body === '') {
            flash('error', 'Write a message before sending.');
            redirect('/messages/' . $conversation['id']);
        }

        $stmt = db()->prepare('SELECT COUNT(*) FROM messages WHERE sender_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)');
        $stmt->execute([(int) $user['id']]);
        if ((int) $stmt->fetchColumn() >= 40) {
            flash('error', 'Too many messages in a short time. Please wait a moment.');
            redirect('/messages/' . $conversation['id']);
        }

        $stmt = db()->prepare('INSERT INTO messages (conversation_id, sender_id, body) VALUES (?, ?, ?)');
        $stmt->execute([(int) $conversation['id'], (int) $user['id'], mb_substr($body, 0, 4000)]);

        $stmt = db()->prepare('UPDATE conversations SET last_message_at = NOW() WHERE id = ?');
        $stmt->execute([(int) $conversation['id']]);

        $recipient = (int) $conversation['buyer_id'] === (int) $user['id']
            ? (int) $conversation['seller_id']
            : (int) $conversation['buyer_id'];

        notify($recipient, 'message', 'New message from ' . $user['full_name'], mb_substr($body, 0, 120), '/messages/' . $conversation['id']);

        redirect('/messages/' . $conversation['id']);
    }

    private function findConversation(int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT c.*, l.title AS listing_title, l.slug AS listing_slug, l.id AS listing_id,
                    ub.full_name AS buyer_name, us.full_name AS seller_name,
                    sb.company_name AS buyer_company, ss.company_name AS seller_company
             FROM conversations c
             JOIN listings l ON l.id = c.listing_id
             JOIN users ub ON ub.id = c.buyer_id
             JOIN users us ON us.id = c.seller_id
             LEFT JOIN sellers sb ON sb.user_id = c.buyer_id
             LEFT JOIN sellers ss ON ss.user_id = c.seller_id
             WHERE c.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    private function authorize(array $conversation, array $user): void
    {
        $isParticipant = (int) $conversation['buyer_id'] === (int) $user['id']
            || (int) $conversation['seller_id'] === (int) $user['id'];

        if (!$isParticipant && !can('messages.moderate')) {
            abort(403, 'This conversation belongs to other marketplace members.');
        }
    }
}
