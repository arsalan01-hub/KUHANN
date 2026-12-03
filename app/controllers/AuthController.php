<?php

declare(strict_types=1);

final class AuthController
{
    public function showLogin(): void
    {
        if (current_user()) {
            redirect($this->homeFor(current_user()));
        }
        view('auth/login', [
            'pageTitle' => 'Log in — KUHANN',
            'metaDescription' => 'Log in to your KUHANN account to manage listings, favourites and messages.',
        ], 'layouts/auth');
    }

    public function login(): void
    {
        $email = (string) input('email');
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            remember_old(['email' => $email]);
            flash('error', 'Please enter your email address and password.');
            redirect('/login');
        }

        [$ok, $error] = Auth::attempt($email, $password);
        if (!$ok) {
            remember_old(['email' => $email]);
            flash('error', $error);
            redirect('/login');
        }

        $user = current_user();
        $intended = $_SESSION['_intended'] ?? null;
        unset($_SESSION['_intended']);

        flash('success', 'Welcome back, ' . $user['full_name'] . '.');
        redirect(is_string($intended) && $intended !== '/login' ? $intended : $this->homeFor($user));
    }

    public function showRegister(): void
    {
        if (current_user()) {
            redirect($this->homeFor(current_user()));
        }
        view('auth/register', [
            'pageTitle' => 'Create an account — KUHANN',
            'metaDescription' => 'Register as a buyer or seller on the KUHANN heavy vehicle marketplace.',
            'countries' => countries_list(),
            'type' => ($_GET['type'] ?? '') === 'seller' ? 'seller' : 'buyer',
        ], 'layouts/auth');
    }

    public function register(): void
    {
        $type = input('type') === 'seller' ? 'seller' : 'buyer';
        $fullName = (string) input('full_name');
        $email = strtolower((string) input('email'));
        $phone = (string) input('phone');
        $countryId = input_int('country_id');
        $city = (string) input('city');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        $company = (string) input('company_name');
        $sellerType = (string) input('seller_type', 'dealer');
        $website = (string) input('website');
        $description = (string) input('description');

        $errors = [];
        if ($fullName = trim((string) input('full_name')) === '') {
            $errors['full_name'] = 'Enter your full name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        } else {
            $stmt = db()->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([strtolower($email)]);
            if ($stmt->fetchColumn()) {
                $errors['email'] = 'An account with this email address already exists.';
            }
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Use at least 8 characters.';
        } elseif ($password !== (string) ($_POST['password_confirmation'] ?? '')) {
            $errors['password_confirmation'] = 'The passwords do not match.';
        }

        $type = input('type', 'buyer') === 'seller' ? 'seller' : 'buyer';
        $fullName = (string) input('full_name');
        $phone = (string) input('phone');
        $countryId = input_int('country_id');
        $city = (string) input('city');
        $companyName = (string) input('company_name');
        $sellerType = (string) input('seller_type', 'dealer');
        $website = (string) input('website');
        $description = (string) input('description');

        $errors = [];
        if (mb_strlen($fullName) < 2) {
            $errors['full_name'] = 'Enter your full name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Use at least 8 characters.';
        }
        if ($password !== (string) ($_POST['password_confirmation'] ?? '')) {
            $errors['password_confirmation'] = 'Passwords do not match.';
        }
        if (!$countryId = (int) input('country_id', 0)) {
            $errors['country_id'] = 'Select your country.';
        }
        if ($type === 'seller') {
            if (mb_strlen($companyName = (string) input('company_name')) < 2) {
                $errors['company_name'] = 'Enter your company name.';
            }
            if (!in_array($sellerType, ['dealer', 'company', 'private'], true)) {
                $sellerType = 'dealer';
            }
        }

        if (!$errors) {
            $stmt = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([strtolower($email)]);
            if ($stmt->fetchColumn()) {
                $errors['email'] = 'An account with this email already exists.';
            }
        }

        if ($errors) {
            remember_old($_POST);
            remember_errors($errors);
            flash('error', 'Please review the highlighted fields.');
            redirect('/register?type=' . $type);
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (email, password_hash, full_name, phone, role, status, country_id, city)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                strtolower($email),
                password_hash($password, PASSWORD_DEFAULT),
                $fullName,
                (string) input('phone'),
                $type === 'seller' ? 'seller' : 'buyer',
                'active',
                $countryId,
                (string) input('city'),
            ]);
            $userId = (int) $pdo->lastInsertId();

            if ($type === 'seller') {
                $stmt = $pdo->prepare(
                    'INSERT INTO sellers (user_id, company_name, seller_type, website, description, verification_status)
                     VALUES (?, ?, ?, ?, ?, \'pending\')'
                );
                $stmt->execute([$userId, $companyName, $sellerType, $website, $description]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO buyer_profiles (user_id) VALUES (?)');
                $stmt->execute([$userId]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('error', 'The account could not be created. Please try again.');
            redirect('/register?type=' . $type);
        }

        $user = ['id' => $userId, 'full_name' => $fullName, 'role' => $type === 'seller' ? 'seller' : 'buyer'];
        Auth::login($user + ['email' => $email, 'status' => 'active', 'country_id' => $countryId]);

        notify($userId, 'account', 'Welcome to KUHANN', $type === 'seller'
            ? 'Your seller account was created. Your company profile is pending verification.'
            : 'Your buyer account was created. Start saving vehicles and searches.', '/account');
        mail_send(strtolower($email), 'Welcome to KUHANN', implode("\n", [
            'Hello ' . $fullName . ',',
            '',
            $type === 'seller'
                ? 'Your seller account was created. Your company profile is pending verification.'
                : 'Your buyer account was created. Start saving vehicles and searches.',
            '',
            'Sign in at ' . (config('app.url') !== '' ? config('app.url') . '/login' : '/login'),
        ]));
        audit('auth.register', 'user', $userId, ['role' => $type]);

        flash('success', 'Your account is ready.');
        redirect($type === 'seller' ? '/dashboard' : '/account');
    }

    public function logout(): void
    {
        Auth::logout();
        flash('success', 'You have been logged out.');
        redirect('/');
    }

    public function showForgot(): void
    {
        view('auth/forgot', [
            'pageTitle' => 'Reset your password — KUHANN',
        ], 'layouts/auth');
    }

    public function sendReset(): void
    {
        $email = strtolower((string) input('email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            remember_old(['email' => $email]);
            flash('error', 'Enter a valid email address.');
            redirect('/forgot-password');
        }

        $stmt = db()->prepare('SELECT id FROM users WHERE email = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$email]);
        $userId = (int) $stmt->fetchColumn();

        if ($userId) {
            $token = bin2hex(random_bytes(32));
            $stmt = db()->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)');
            $stmt->execute([$userId, hash('sha256', $token), date('Y-m-d H:i:s', time() + 3600)]);
            audit('auth.password_reset_requested', 'user', $userId);

            if (is_preview()) {
                // Email delivery is not configured in this environment. The link is
                // shown here only in preview mode so the flow can be completed.
                $_SESSION['_reset_link'] = '/reset-password?token=' . $token . '&email=' . rawurlencode($email);
            }
        }

        flash('info', 'If an account exists for that email address, a password reset link has been generated.');
        redirect('/forgot-password');
    }

    public function showReset(): void
    {
        view('auth/reset', [
            'pageTitle' => 'Choose a new password — KUHANN',
            'token' => (string) ($_GET['token'] ?? ''),
            'email' => (string) ($_GET['email'] ?? ''),
        ], 'layouts/auth');
    }

    public function reset(): void
    {
        $token = (string) input('token');
        $email = strtolower((string) input('email'));
        $password = (string) ($_POST['password'] ?? '');

        $errors = [];
        if (strlen($password) < 8) {
            $errors['password'] = 'Use at least 8 characters.';
        }
        if ($password !== (string) ($_POST['password_confirmation'] ?? '')) {
            $errors['password_confirmation'] = 'Passwords do not match.';
        }
        if ($token === '' || $email === '') {
            $errors['token'] = 'This reset link is incomplete.';
        }

        $resetRow = null;
        if (!$errors) {
            $stmt = db()->prepare(
                'SELECT pr.*, u.id AS user_id FROM password_resets pr
                 JOIN users u ON u.id = pr.user_id
                 WHERE pr.token_hash = ? AND u.email = ? AND pr.used_at IS NULL AND pr.expires_at > NOW()
                 ORDER BY pr.id DESC LIMIT 1'
            );
            $stmt->execute([hash('sha256', $token), $email]);
            $resetRow = $stmt->fetch();
            if (!$resetRow) {
                $errors['token'] = 'This reset link is invalid or has expired.';
            }
        }

        if ($errors) {
            remember_errors($errors);
            flash('error', 'The password could not be reset.');
            redirect('/reset-password?token=' . rawurlencode($token) . '&email=' . rawurlencode($email));
        }

        $pdo = db();
        $stmt = $pdo->prepare('UPDATE users SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?');
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), (int) $resetRow['user_id']]);

        $stmt = $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?');
        $stmt->execute([(int) $resetRow['id']]);

        audit('auth.password_reset', 'user', (int) $resetRow['user_id']);
        notify((int) $resetRow['user_id'], 'security', 'Your password was changed', 'If this was not you, contact KUHANN support immediately.', '/account/profile');

        flash('success', 'Your password has been updated. Please log in.');
        redirect('/login');
    }

    private function homeFor(array $user): string
    {
        return match ($user['role']) {
            'superadmin', 'admin', 'manager', 'staff' => '/admin',
            'seller' => '/dashboard',
            default => '/account',
        };
    }
}
