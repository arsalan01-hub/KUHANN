<?php

declare(strict_types=1);

final class PageController
{
    public function about(): void
    {
        view('pages/static', [
            'pageTitle' => setting('page.about_title', 'About KUHANN') . ' — KUHANN',
            'metaDescription' => mb_substr(strip_tags((string) setting('page.about_body', '')), 0, 155),
            'canonical' => absolute_url('/about'),
            'heading' => setting('page.about_title', 'About KUHANN'),
            'body' => setting('page.about_body', ''),
            'eyebrow' => 'Company',
        ]);
    }

    public function contact(): void
    {
        view('pages/contact', [
            'pageTitle' => 'Contact KUHANN',
            'metaDescription' => 'Contact the KUHANN marketplace team about listings, accounts or partnerships.',
            'canonical' => absolute_url('/contact'),
            'body' => setting('page.contact_body', ''),
        ]);
    }

    public function sendContact(): void
    {
        $name = trim((string) input('name'));
        $email = trim((string) input('email'));
        $subject = trim((string) input('subject'));
        $message = trim((string) input('message'));

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Enter your name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if (mb_strlen($message) < 10) {
            $errors['message'] = 'Please write at least 10 characters.';
        }

        if ($errors) {
            remember_errors($errors);
            remember_old(['name' => $name, 'email' => $email, 'subject' => $subject, 'message' => $message]);
            flash('error', 'Please review the contact form.');
            redirect('/contact');
        }

        $stmt = db()->prepare('INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $email, mb_substr($subject, 0, 190), mb_substr($message, 0, 4000)]);

        foreach (db()->query("SELECT id FROM users WHERE role = 'superadmin' AND status = 'active'")->fetchAll() as $admin) {
            notify((int) $admin['id'], 'contact', 'Contact form: ' . ($subject ?: 'General inquiry'), $name . ' (' . $email . ')', '/admin');
        }
        audit('contact.received', 'contact', null, ['email' => $email]);

        flash('success', 'Thank you. Your message has been received by the KUHANN team.');
        redirect('/contact');
    }

    public function privacy(): void
    {
        view('pages/static', [
            'pageTitle' => setting('page.privacy_title', 'Privacy Policy') . ' — KUHANN',
            'metaDescription' => 'How KUHANN handles personal data.',
            'canonical' => absolute_url('/privacy-policy'),
            'heading' => setting('page.privacy_title', 'Privacy Policy'),
            'body' => setting('page.privacy_body', ''),
            'eyebrow' => 'Legal',
        ]);
    }

    public function terms(): void
    {
        view('pages/static', [
            'pageTitle' => setting('page.terms_title', 'Terms and Conditions') . ' — KUHANN',
            'metaDescription' => 'The terms that apply to using the KUHANN marketplace.',
            'canonical' => absolute_url('/terms'),
            'heading' => setting('page.terms_title', 'Terms and Conditions'),
            'body' => setting('page.terms_body', ''),
            'eyebrow' => 'Legal',
        ]);
    }

    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');

        $urls = [
            ['loc' => absolute_url('/'), 'priority' => '1.0'],
            ['loc' => absolute_url('/trucks'), 'priority' => '0.9'],
            ['loc' => absolute_url('/trailers'), 'priority' => '0.9'],
            ['loc' => absolute_url('/commercial-vehicles'), 'priority' => '0.9'],
            ['loc' => absolute_url('/sellers'), 'priority' => '0.7'],
            ['loc' => absolute_url('/about'), 'priority' => '0.5'],
            ['loc' => absolute_url('/contact'), 'priority' => '0.5'],
            ['loc' => absolute_url('/privacy-policy'), 'priority' => '0.3'],
            ['loc' => absolute_url('/terms'), 'priority' => '0.3'],
        ];

        foreach (nav_categories() as $group) {
            foreach ($group as $category) {
                $urls[] = ['loc' => absolute_url('/category/' . $category['slug']), 'priority' => '0.7'];
            }
        }

        $stmt = db()->query("SELECT id, slug, updated_at FROM listings WHERE status = 'published' AND deleted_at IS NULL ORDER BY published_at DESC");
        foreach ($stmt->fetchAll() as $row) {
            $urls[] = [
                'loc' => absolute_url('/vehicle/' . $row['id'] . '-' . $row['slug']),
                'lastmod' => date('c', strtotime((string) $row['updated_at'])),
                'priority' => '0.8',
            ];
        }

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $url) {
            echo '  <url><loc>' . e($url['loc']) . '</loc>';
            if (!empty($url['lastmod'])) {
                echo '<lastmod>' . e($url['lastmod']) . '</lastmod>';
            }
            echo '<priority>' . e($url['priority']) . '</priority></url>' . "\n";
        }
        echo '</urlset>';
        exit;
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\n";
        echo "Disallow: /admin\n";
        echo "Disallow: /dashboard\n";
        echo "Disallow: /account\n";
        echo "Disallow: /messages\n";
        echo "Disallow: /notifications\n";
        echo "Allow: /\n\n";
        echo 'Sitemap: ' . absolute_url('/sitemap.xml') . "\n";
        exit;
    }
}
