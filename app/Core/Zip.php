<?php

declare(strict_types=1);

namespace Fortress\Core;

/**
 * Minimal ZIP writer.
 *
 * Fortress ships without any runtime dependency, so the release archive is
 * written by hand instead of relying on ext-zip. Entries are deflated when zlib
 * is available and already-compressed file types (woff2, png, jpg...) are stored
 * as-is. The output is a standard ZIP 2.0 archive readable by every unzip tool.
 */
final class Zip
{
    /** @var resource */
    private $handle;

    /** @var list<array{name: string, offset: int, crc: int, comp: int, size: int, method: int, time: int, date: int, dir: bool}> */
    private array $entries = [];

    private bool $closed = false;

    public function __construct(private string $path)
    {
        $handle = @fopen($path, 'wb');
        if ($handle === false) {
            throw new \RuntimeException('Unable to create the archive.');
        }
        $this->handle = $handle;
    }

    public function addFile(string $localName, string $source, int $mtime = 0): void
    {
        $data = @file_get_contents($source);
        if ($data === false) {
            return;
        }
        $this->addString($localName, $data, $mtime > 0 ? $mtime : (int) @filemtime($source));
    }

    public function addEmptyDir(string $localName, int $mtime = 0): void
    {
        $name = rtrim(str_replace('\\', '/', $localName), '/') . '/';
        [$time, $date] = self::dosTime($mtime > 0 ? $mtime : time());
        $this->write($name, '', 0, 0, 0, $time, $date, true);
    }

    public function addString(string $localName, string $data, int $mtime = 0): void
    {
        $name = ltrim(str_replace('\\', '/', $localName), '/');
        if ($name === '') {
            return;
        }

        $size = strlen($data);
        $crc = self::crc32($data);
        [$time, $date] = self::dosTime($mtime > 0 ? $mtime : time());

        $method = 0;
        $payload = $data;
        if ($size > 400 && !self::isPacked($name) && function_exists('gzdeflate')) {
            $deflated = gzdeflate($data, 6);
            if (is_string($deflated) && $deflated !== '' && strlen($deflated) < $size) {
                $method = 8;
                $payload = $deflated;
            }
        }

        $this->write($name, $payload, $crc, $size, $method, $time, $date, false);
    }

    public function close(): void
    {
        if ($this->closed) {
            return;
        }
        $this->closed = true;

        $offset = (int) ftell($this->handle);
        foreach ($this->entries as $entry) {
            $external = $entry['dir'] ? ((040755 << 16) | 0x10) : (0100644 << 16);
            fwrite($this->handle, pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,
                0x031e,
                20,
                0x0800,
                $entry['method'],
                $entry['time'],
                $entry['date'],
                $entry['crc'],
                $entry['comp'],
                $entry['size'],
                strlen($entry['name']),
                0,
                0,
                0,
                0,
                $external,
                $entry['offset']
            ));
            fwrite($this->handle, $entry['name']);
        }

        $directorySize = (int) ftell($this->handle) - $offset;
        $count = count($this->entries);
        fwrite($this->handle, pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, $directorySize, $offset, 0));

        fclose($this->handle);
    }

    private function write(string $name, string $payload, int $crc, int $size, int $method, int $time, int $date, bool $dir): void
    {
        $offset = (int) ftell($this->handle);
        $compressed = strlen($payload);

        fwrite($this->handle, pack(
            'VvvvvvVVVvv',
            0x04034b50,
            20,
            0x0800,
            $method,
            $time,
            $date,
            $crc,
            $compressed,
            $size,
            strlen($name),
            0
        ));
        fwrite($this->handle, $name);
        if ($compressed > 0) {
            fwrite($this->handle, $payload);
        }

        $this->entries[] = [
            'name' => $name,
            'offset' => $offset,
            'crc' => $crc,
            'comp' => $compressed,
            'size' => $size,
            'method' => $method,
            'time' => $time,
            'date' => $date,
            'dir' => $dir,
        ];
    }

    private static function crc32(string $data): int
    {
        return (int) sprintf('%u', crc32($data));
    }

    /** @return array{0: int, 1: int} DOS time, DOS date */
    private static function dosTime(int $timestamp): array
    {
        $parts = getdate($timestamp);
        $year = max(1980, min(2107, (int) $parts['year']));
        $time = ((int) $parts['hours'] << 11) | ((int) $parts['minutes'] << 5) | ((int) $parts['seconds'] >> 1);
        $date = (($year - 1980) << 9) | ((int) $parts['mon'] << 5) | (int) $parts['mday'];
        return [$time, $date];
    }

    private static function isPacked(string $name): bool
    {
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        return in_array($extension, ['woff2', 'woff', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'zip', 'gz', 'mp4', 'webm', 'mp3', 'pdf'], true);
    }
}
