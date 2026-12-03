<?php

declare(strict_types=1);

namespace Kuhann\Tests\Support;

use CURLFile;
use RuntimeException;

/**
 * Cookie-aware HTTP client that drives the marketplace the way a browser does:
 * it keeps the session cookie between requests, reads CSRF tokens from rendered
 * forms and sends real multipart file uploads.
 */
final class HttpClient
{
    /** @var array<string, string> */
    private array $cookies = [];

    private int $status = 0;

    /** @var array<string, list<string>> */
    private array $headers = [];

    private string $body = '';

    public function __construct(private readonly string $baseUrl)
    {
    }

    public function get(string $path): self
    {
        return $this->request('GET', $path);
    }

    /**
     * @param array<string, scalar|null> $fields
     */
    public function post(string $path, array $fields = []): self
    {
        return $this->request('POST', $path, $fields);
    }

    /**
     * @param array<string, scalar|null> $fields
     * @param list<array{field: string, path: string, type?: string, name?: string}> $files
     */
    public function postMultipart(string $path, array $fields, array $files): self
    {
        return $this->request('POST', $path, $fields, $files);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function header(string $name): ?string
    {
        $values = $this->headers[strtolower($name)] ?? [];

        return $values === [] ? null : (string) end($values);
    }

    public function location(): ?string
    {
        return $this->header('location');
    }

    /**
     * Extracts the CSRF token from the form rendered by the last response.
     */
    public function csrf(): string
    {
        if (!preg_match('/name="_token"\s+value="([^"]+)"/', $this->body, $matches)) {
            throw new RuntimeException('No CSRF token in the response body.');
        }

        return $matches[1];
    }

    /**
     * @param array<string, scalar|null> $fields
     * @param list<array{field: string, path: string, type?: string, name?: string}> $files
     */
    private function request(string $method, string $path, array $fields = [], array $files = []): self
    {
        $handle = curl_init($this->baseUrl . $path);
        if ($handle === false) {
            throw new RuntimeException('Could not initialise cURL.');
        }

        $responseHeaders = [];

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => ['Accept: text/html,application/json'],
            CURLOPT_COOKIE => $this->cookieHeader(),
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$responseHeaders): int {
                $trimmed = trim($line);
                if ($trimmed === '') {
                    return strlen($line);
                }
                if (str_starts_with($trimmed, 'HTTP/')) {
                    $responseHeaders = [];
                    return strlen($line);
                }
                [$name, $value] = array_pad(explode(':', $trimmed, 2), 2, '');
                $responseHeaders[strtolower(trim($name))][] = trim($value);

                return strlen($line);
            },
        ]);

        if ($method === 'POST') {
            if ($files !== []) {
                $payload = $fields;
                $seen = [];
                foreach ($files as $file) {
                    $curlFile = new CURLFile(
                        $file['path'],
                        $file['type'] ?? 'application/octet-stream',
                        $file['name'] ?? basename($file['path'])
                    );
                    $field = $file['field'];
                    $seen[$field] = ($seen[$field] ?? 0) + 1;

                    // cURL accepts one CURLFile per field; further files of the
                    // same input use an explicit index so PHP still parses them
                    // into a single $_FILES array.
                    if ($seen[$field] === 1) {
                        $payload[$field] = $curlFile;
                    } else {
                        $payload[rtrim($field, '[]') . '[' . ($seen[$field] - 1) . ']'] = $curlFile;
                    }
                }
                curl_setopt($handle, CURLOPT_POSTFIELDS, $payload);
            } else {
                curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($fields));
            }
        }

        $body = curl_exec($handle);
        $error = curl_error($handle);
        $this->status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);

        if ($body === false) {
            throw new RuntimeException("HTTP request to {$path} failed: {$error}");
        }

        $this->headers = $responseHeaders;
        $this->body = (string) $body;
        $this->storeCookies($responseHeaders['set-cookie'] ?? []);

        return $this;
    }

    private function cookieHeader(): string
    {
        $pairs = [];
        foreach ($this->cookies as $name => $value) {
            $pairs[] = $name . '=' . $value;
        }

        return implode('; ', $pairs);
    }

    /**
     * @param list<string> $cookieHeaders
     */
    private function storeCookies(array $cookieHeaders): void
    {
        foreach ($cookieHeaders as $cookie) {
            $pair = explode(';', $cookie, 2)[0];
            if (!str_contains($pair, '=')) {
                continue;
            }
            [$name, $value] = explode('=', $pair, 2);
            $name = trim($name);
            $value = trim($value);

            if ($name === '') {
                continue;
            }
            if ($value === '' || $value === 'deleted') {
                unset($this->cookies[$name]);
                continue;
            }

            $this->cookies[$name] = $value;
        }
    }
}
