<?php

declare(strict_types=1);

namespace Fortress\Core;

final class Response
{
    /** @var callable|null */
    private $sender = null;

    /** @param array<string, string> $headers */
    public function __construct(
        private int $status = 200,
        private string $body = '',
        private array $headers = []
    ) {
    }

    /**
     * Stream a body produced at send time (large media, range requests).
     *
     * @param callable(): void $sender
     * @param array<string, string> $headers
     */
    public static function stream(callable $sender, int $status = 200, array $headers = []): self
    {
        $response = new self($status, '', $headers);
        $response->sender = $sender;
        return $response;
    }

    public static function html(string $body, int $status = 200, array $headers = []): self
    {
        return new self($status, $body, $headers + ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public static function json(mixed $data, int $status = 200, array $headers = []): self
    {
        $json = json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
        return new self(
            $status,
            $json === false ? '{"error":{"code":"json_error","message":"Encoding failed"}}' : $json,
            $headers + [
                'Content-Type' => 'application/json; charset=utf-8',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public static function text(string $body, int $status = 200, array $headers = []): self
    {
        return new self($status, $body, $headers + ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public static function xml(string $body, int $status = 200): self
    {
        return new self($status, $body, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    public static function redirect(string $target, int $status = 302): self
    {
        if (str_contains($target, "\r") || str_contains($target, "\n")) {
            $target = '/';
        }
        return new self($status, '', ['Location' => $target]);
    }

    public static function noContent(): self
    {
        return new self(204, '', []);
    }

    /**
     * Serve a file from disk with safe headers and conditional GET support.
     */
    public static function file(string $path, string $mime, bool $download = false, string $filename = '', int $cacheSeconds = 3600): self
    {
        if (!is_file($path) || !is_readable($path)) {
            return new self(404, 'Not found', ['Content-Type' => 'text/plain; charset=utf-8']);
        }

        $size = (int) filesize($path);
        $mtime = (int) filemtime($path);
        $etag = '"' . hash_file('sha256', $path) . '"';
        $ifNoneMatch = $_SERVER['HTTP_IF_NONE_MATCH'] ?? '';
        if (is_string($ifNoneMatch) && trim($ifNoneMatch) === $etag) {
            return new self(304, '', [
                'ETag' => $etag,
                'Cache-Control' => 'public, max-age=' . $cacheSeconds,
            ]);
        }

        $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename !== '' ? $filename : basename($path)) ?? 'file';

        return new self(200, '', [
            'Content-Type' => $mime,
            'Content-Length' => (string) $size,
            'Content-Disposition' => ($download ? 'attachment' : 'inline') . '; filename="' . $safeName . '"',
            'X-Content-Type-Options' => 'nosniff',
            'ETag' => $etag,
            'Last-Modified' => gmdate('D, d M Y H:i:s', $mtime) . ' GMT',
            'Cache-Control' => 'public, max-age=' . $cacheSeconds,
            'Accept-Ranges' => 'none',
            'X-File-Path' => $path,
        ]);
    }

    /**
     * Serve a file that must stay seekable: video and audio players send a
     * Range header, and answering with the whole body breaks scrubbing.
     * Single-range requests are honoured (206); anything unparsable falls back
     * to the full body (200).
     */
    public static function rangedFile(string $path, string $mime, bool $download = false, string $filename = '', int $cacheSeconds = 3600): self
    {
        if (!is_file($path) || !is_readable($path)) {
            return new self(404, 'Not found', ['Content-Type' => 'text/plain; charset=utf-8']);
        }

        $size = (int) filesize($path);
        $mtime = (int) filemtime($path);
        $etag = '"' . hash_file('sha256', $path) . '"';
        $ifNoneMatch = $_SERVER['HTTP_IF_NONE_MATCH'] ?? '';
        if (is_string($ifNoneMatch) && trim($ifNoneMatch) === $etag) {
            return new self(304, '', [
                'ETag' => $etag,
                'Cache-Control' => 'public, max-age=' . $cacheSeconds,
            ]);
        }

        $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename !== '' ? $filename : basename($path)) ?? 'file';
        $headers = [
            'Content-Type' => $mime,
            'Content-Disposition' => ($download ? 'attachment' : 'inline') . '; filename="' . $safeName . '"',
            'X-Content-Type-Options' => 'nosniff',
            'ETag' => $etag,
            'Last-Modified' => gmdate('D, d M Y H:i:s', $mtime) . ' GMT',
            'Cache-Control' => 'public, max-age=' . $cacheSeconds,
            'Accept-Ranges' => 'bytes',
        ];

        $start = 0;
        $end = $size - 1;
        $status = 200;
        $range = (string) ($_SERVER['HTTP_RANGE'] ?? '');
        if ($range !== '' && preg_match('/^bytes=(\d*)-(\d*)$/', trim($range), $match) === 1) {
            if ($match[1] !== '') {
                $start = (int) $match[1];
            }
            if ($match[2] !== '') {
                $end = (int) $match[2];
            }
            if ($start > $end || $start >= $size) {
                return new self(416, '', ['Content-Range' => 'bytes */' . $size]);
            }
            $end = min($end, $size - 1);
            $status = 206;
            $headers['Content-Range'] = 'bytes ' . $start . '-' . $end . '/' . $size;
        }

        $length = $end - $start + 1;
        $headers['Content-Length'] = (string) $length;

        return self::stream(static function () use ($path, $start, $length): void {
            $handle = fopen($path, 'rb');
            if ($handle === false) {
                return;
            }
            fseek($handle, $start);
            $remaining = $length;
            while ($remaining > 0 && !feof($handle)) {
                $buffer = fread($handle, (int) min(262144, $remaining));
                if ($buffer === false || $buffer === '') {
                    break;
                }
                echo $buffer;
                $remaining -= strlen($buffer);
                if (function_exists('ob_get_level') && ob_get_level() > 0) {
                    @ob_flush();
                }
                flush();
            }
            fclose($handle);
        }, $status, $headers);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function withStatus(int $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function withHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }

    public function send(bool $sendBody = true): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            $isFile = isset($this->headers['X-File-Path']);
            $filePath = $this->headers['X-File-Path'] ?? null;
            unset($this->headers['X-File-Path']);
            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value, true);
            }
            if ($this->sender !== null) {
                if ($sendBody) {
                    ($this->sender)();
                }
                return;
            }
            if ($isFile && is_string($filePath) && is_file($filePath) && $this->status === 200) {
                if ($sendBody) {
                    readfile($filePath);
                }
                return;
            }
        } elseif (isset($this->headers['X-File-Path'])) {
            unset($this->headers['X-File-Path']);
        }

        if ($sendBody && $this->body !== '') {
            echo $this->body;
        }
    }
}
