<?php

declare(strict_types=1);

/**
 * Minimal SMTP client for transactional email (registration welcome, inquiries).
 *
 * The relay is configured through the MAIL_* environment variables. In the
 * sandbox it points at a local Mailpit instance, so messages are captured
 * inside the environment and never leave it.
 */
final class Mailer
{
    private const TIMEOUT = 10;

    /** @var array<string, mixed> */
    private array $config;

    /** @param array<string, mixed> $config */
    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public static function fromConfig(): self
    {
        return new self((array) config('mail', []));
    }

    public function send(string $to, string $subject, string $body): bool
    {
        try {
            $this->deliver($to, $subject, $body);

            return true;
        } catch (Throwable $e) {
            error_log('Mailer: ' . $e->getMessage());

            return false;
        }
    }

    private function deliver(string $to, string $subject, string $body): void
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Invalid recipient address.');
        }

        $host = (string) ($this->config['host'] ?? 'localhost');
        $port = (int) ($this->config['port'] ?? 25);

        $socket = @stream_socket_client('tcp://' . $host . ':' . $port, $errno, $errstr, self::TIMEOUT);
        if (!is_resource($socket)) {
            throw new RuntimeException("Cannot reach the SMTP relay {$host}:{$port} ({$errstr}).");
        }
        stream_set_timeout($socket, self::TIMEOUT);

        try {
            $this->expect($socket, [220]);
            $this->command($socket, 'EHLO ' . (gethostname() ?: 'kuhann.local'), [250]);

            $username = (string) ($this->config['username'] ?? '');
            if ($username !== '') {
                $this->command($socket, 'AUTH LOGIN', [334]);
                $this->command($socket, base64_encode($username), [334]);
                $this->command($socket, base64_encode((string) ($this->config['password'] ?? '')), [235]);
            }

            $from = (string) ($this->config['from'] ?? 'no-reply@kuhann.local');
            $fromName = (string) ($this->config['from_name'] ?? 'KUHANN');

            $this->command($socket, 'MAIL FROM:<' . $from . '>', [250]);
            $this->command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
            $this->command($socket, 'DATA', [354]);

            $message = implode("\r\n", [
                'Date: ' . date(DATE_RFC2822),
                'From: ' . $this->encodeHeader($fromName) . ' <' . $from . '>',
                'To: <' . $to . '>',
                'Subject: ' . $this->encodeHeader($subject),
                'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $host . '>',
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: 8bit',
                '',
                $this->dotStuff($body),
            ]);

            fwrite($socket, $message . "\r\n.\r\n");
            $this->expect($socket, [250]);
            fwrite($socket, "QUIT\r\n");
        } finally {
            fclose($socket);
        }
    }

    /**
     * @param resource $socket
     * @param list<int> $codes
     */
    private function command($socket, string $command, array $codes): void
    {
        fwrite($socket, $command . "\r\n");
        $this->expect($socket, $codes);
    }

    /**
     * @param resource $socket
     * @param list<int> $codes
     */
    private function expect($socket, array $codes): void
    {
        $response = '';
        while (($line = fgets($socket)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }

        if (!in_array((int) substr($response, 0, 3), $codes, true)) {
            throw new RuntimeException('SMTP relay error: ' . trim($response));
        }
    }

    private function dotStuff(string $body): string
    {
        $body = str_replace(["\r\n", "\r"], "\n", $body);
        $lines = array_map(
            static fn (string $line): string => str_starts_with($line, '.') ? '.' . $line : $line,
            explode("\n", $body)
        );

        return implode("\r\n", $lines);
    }

    private function encodeHeader(string $value): string
    {
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }
}
