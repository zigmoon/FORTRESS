<?php

declare(strict_types=1);

namespace Fortress\Core;

/**
 * Minimal ZIP reader.
 *
 * The counterpart of {@see Zip}: Fortress ships without runtime dependencies, so
 * an uploaded plugin archive is read by hand instead of relying on ext-zip.
 * Stored (method 0) and deflated (method 8) entries are supported, which covers
 * every archive produced by a normal `zip` command, Finder, or Windows Explorer.
 *
 * The reader is deliberately strict, because its input comes from a browser:
 *
 * - names are rejected if they are absolute, contain `..`, a backslash, or a
 *   null byte, so an entry can never be written outside the target directory;
 * - the number of entries and the total uncompressed size are capped, so a
 *   "zip bomb" is refused before anything is decompressed;
 * - an entry whose decompressed data does not match its declared CRC is
 *   rejected rather than half-installed.
 */
final class ZipReader
{
    private const MAX_ENTRIES = 2000;
    private const MAX_TOTAL_BYTES = 33554432; // 32 MB uncompressed

    /** @var resource */
    private $handle;

    private int $size;

    /** @param string $path Existing archive */
    public function __construct(private string $path)
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            throw new \RuntimeException('Archive cannot be opened.');
        }
        $this->handle = $handle;
        $stat = fstat($handle);
        $this->size = (int) ($stat['size'] ?? 0);
        if ($this->size < 22) {
            fclose($this->handle);
            throw new \RuntimeException('Archive is empty.');
        }
    }

    public function __destruct()
    {
        if (is_resource($this->handle)) {
            fclose($this->handle);
        }
    }

    /**
     * Read every file entry.
     *
     * @return array<string, string> local name => contents
     * @throws \RuntimeException on a corrupt, encrypted or oversized archive
     */
    public function files(): array
    {
        $offset = $this->centralDirectoryOffset();
        $count = $this->entryCount();
        if ($count > self::MAX_ENTRIES) {
            throw new \RuntimeException('Archive contains too many entries.');
        }

        $files = [];
        $total = 0;
        $position = $offset;

        for ($index = 0; $index < $count; $index++) {
            $header = $this->read($position, 46);
            if (strlen($header) < 46 || unpack('V', substr($header, 0, 4))[1] !== 0x02014b50) {
                throw new \RuntimeException('Corrupt central directory.');
            }
            $meta = unpack(
                'vversionMade/vversionNeeded/vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vuncompressed/vnameLength/vextraLength/vcommentLength/vdisk/vinternal/Vexternal/VlocalOffset',
                substr($header, 4, 42)
            );
            if (!is_array($meta)) {
                throw new \RuntimeException('Corrupt central directory.');
            }

            $name = $this->read($position + 46, (int) $meta['nameLength']);
            $position += 46 + (int) $meta['nameLength'] + (int) $meta['extraLength'] + (int) $meta['commentLength'];

            if ($name === '' || str_ends_with($name, '/')) {
                continue;
            }
            self::assertSafeName($name);

            if (((int) $meta['flags'] & 0x1) === 0x1) {
                throw new \RuntimeException('Encrypted archives are not supported.');
            }

            $method = (int) $meta['method'];
            if ($method !== 0 && $method !== 8) {
                throw new \RuntimeException('Unsupported compression method.');
            }

            $uncompressed = (int) $meta['uncompressed'];
            $total += $uncompressed;
            if ($total > self::MAX_TOTAL_BYTES) {
                throw new \RuntimeException('Archive is too large once uncompressed.');
            }

            $local = $this->read((int) $meta['localOffset'], 30);
            if (strlen($local) < 30 || unpack('V', substr($local, 0, 4))[1] !== 0x04034b50) {
                throw new \RuntimeException('Corrupt local header.');
            }
            $localMeta = unpack('vnameLength/vextraLength', substr($local, 26, 4));
            if (!is_array($localMeta)) {
                throw new \RuntimeException('Corrupt local header.');
            }
            $dataStart = (int) $meta['localOffset'] + 30 + (int) $localMeta['nameLength'] + (int) $localMeta['extraLength'];
            $raw = $this->read($dataStart, (int) $meta['compressed']);

            $data = $method === 8 ? @gzinflate($raw) : $raw;
            if (!is_string($data)) {
                throw new \RuntimeException('Entry cannot be decompressed: ' . $name);
            }
            if (strlen($data) !== $uncompressed || (int) sprintf('%u', crc32($data)) !== (int) $meta['crc']) {
                throw new \RuntimeException('Entry is corrupt: ' . $name);
            }

            $files[$name] = $data;
        }

        return $files;
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_keys($this->files());
    }

    private function centralDirectoryOffset(): int
    {
        /* The end-of-central-directory record sits in the last 64 KB + its own
           length; scanning backwards finds it without trusting a stored offset. */
        $window = min($this->size, 65557);
        $tail = $this->read($this->size - $window, $window);
        $found = strrpos($tail, "PK\x05\x06");
        if ($found === false) {
            throw new \RuntimeException('Not a ZIP archive.');
        }
        $record = substr($tail, $found, 22);
        if (strlen($record) < 22) {
            throw new \RuntimeException('Corrupt archive footer.');
        }
        $meta = unpack('vdisk/vcdDisk/ventriesDisk/ventries/Vsize/Voffset', substr($record, 4, 16));
        if (!is_array($meta)) {
            throw new \RuntimeException('Corrupt archive footer.');
        }

        return (int) $meta['offset'];
    }

    private function entryCount(): int
    {
        $window = min($this->size, 65557);
        $tail = $this->read($this->size - $window, $window);
        $found = strrpos($tail, "PK\x05\x06");
        if ($found === false) {
            throw new \RuntimeException('Not a ZIP archive.');
        }
        $meta = unpack('vdisk/vcdDisk/ventriesDisk/ventries', substr($tail, $found + 4, 8));
        if (!is_array($meta)) {
            throw new \RuntimeException('Corrupt archive footer.');
        }

        return (int) $meta['entries'];
    }

    private function read(int $offset, int $length): string
    {
        if ($length <= 0 || $offset < 0 || $offset >= $this->size) {
            return '';
        }
        if (fseek($this->handle, $offset) !== 0) {
            return '';
        }

        return (string) fread($this->handle, $length);
    }

    private static function assertSafeName(string $name): void
    {
        if (str_contains($name, "\0")
            || str_contains($name, '\\')
            || str_starts_with($name, '/')
            || preg_match('#^[A-Za-z]:#', $name) === 1
            || in_array('..', explode('/', $name), true)
            || preg_match('#^[a-zA-Z0-9_./\- ]+$#', $name) !== 1) {
            throw new \RuntimeException('Unsafe path in archive: ' . $name);
        }
    }
}
