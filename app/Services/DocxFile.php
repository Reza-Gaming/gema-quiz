<?php

namespace App\Services;

use RuntimeException;

/**
 * Pembaca dan pembuat file DOCX sederhana.
 *
 * Aplikasi ini tidak selalu memiliki ekstensi PHP "zip" aktif, sehingga
 * arsip DOCX dibaca/ditulis langsung memakai format ZIP + zlib.
 */
class DocxFile
{
    private const MAX_UNCOMPRESSED_BYTES = 20 * 1024 * 1024;

    public static function readEntry(string $path, string $entryName): ?string
    {
        $normalizedTarget = ltrim(str_replace('\\', '/', $entryName), '/');
        $archive = @file_get_contents($path);

        if ($archive === false || strncmp($archive, "PK", 2) !== 0) {
            return null;
        }

        $centralDirectory = self::findCentralDirectory($archive);

        if ($centralDirectory === null) {
            return null;
        }

        [$entries, $offset] = $centralDirectory;

        for ($i = 0; $i < $entries; $i++) {
            if (substr($archive, $offset, 4) !== "PK\x01\x02") {
                break;
            }

            $header = unpack(
                'vversionMade/vversionNeeded/vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vuncompressed/' .
                'vnameLength/vextraLength/vcommentLength/vdiskStart/vinternal/Vexternal/VlocalOffset',
                substr($archive, $offset + 4, 42)
            );

            if ($header === false) {
                return null;
            }

            $name = ltrim(str_replace('\\', '/', substr($archive, $offset + 46, $header['nameLength'])), '/');
            $offset += 46 + $header['nameLength'] + $header['extraLength'] + $header['commentLength'];

            if ($name !== $normalizedTarget) {
                continue;
            }

            if ($header['uncompressed'] > self::MAX_UNCOMPRESSED_BYTES) {
                return null;
            }

            return self::extractLocalEntry($archive, $header['localOffset'], $header['uncompressed']);
        }

        return null;
    }

    /**
     * Baca semua entri yang ada di dalam arsip docx (nama entri => isi binary).
     *
     * @return array<string, string>
     */
    public static function readAllEntries(string $path): array
    {
        $archive = @file_get_contents($path);
        if ($archive === false || strncmp($archive, "PK", 2) !== 0) {
            return [];
        }

        $centralDirectory = self::findCentralDirectory($archive);
        if ($centralDirectory === null) {
            return [];
        }

        [$entriesCount, $offset] = $centralDirectory;
        $result = [];

        for ($i = 0; $i < $entriesCount; $i++) {
            if (substr($archive, $offset, 4) !== "PK\x01\x02") {
                break;
            }

            $header = unpack(
                'vversionMade/vversionNeeded/vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vuncompressed/' .
                'vnameLength/vextraLength/vcommentLength/vdiskStart/vinternal/Vexternal/VlocalOffset',
                substr($archive, $offset + 4, 42)
            );

            if ($header === false) {
                break;
            }

            $rawName = substr($archive, $offset + 46, $header['nameLength']);
            $normalizedName = ltrim(str_replace('\\', '/', $rawName), '/');
            $offset += 46 + $header['nameLength'] + $header['extraLength'] + $header['commentLength'];

            if ($header['uncompressed'] <= self::MAX_UNCOMPRESSED_BYTES) {
                $content = self::extractLocalEntry($archive, $header['localOffset'], $header['uncompressed']);
                if ($content !== null) {
                    $result[$normalizedName] = $content;
                }
            }
        }

        return $result;
    }

    /**
     * @param  array<string, string>  $entries
     */
    public static function create(array $entries): string
    {
        $localData = '';
        $centralData = '';
        $offset = 0;

        [$dosTime, $dosDate] = self::dosTimestamp();

        foreach ($entries as $name => $content) {
            $crc = crc32($content);
            $compressed = gzdeflate($content, 9);

            if ($compressed === false) {
                throw new RuntimeException('Gagal mengompresi file Word.');
            }

            $nameLength = strlen($name);
            $compressedLength = strlen($compressed);
            $uncompressedLength = strlen($content);
            $flags = 0x0800; // Nama file UTF-8.

            $localHeader = "PK\x03\x04" . pack(
                'vvvvvVVVvv',
                20,
                $flags,
                8,
                $dosTime,
                $dosDate,
                $crc,
                $compressedLength,
                $uncompressedLength,
                $nameLength,
                0
            ) . $name;

            $localData .= $localHeader . $compressed;

            $centralData .= "PK\x01\x02" . pack(
                'vvvvvvVVVvvvvvVV',
                20,
                20,
                $flags,
                8,
                $dosTime,
                $dosDate,
                $crc,
                $compressedLength,
                $uncompressedLength,
                $nameLength,
                0,
                0,
                0,
                0,
                0,
                $offset
            ) . $name;

            $offset += strlen($localHeader) + $compressedLength;
        }

        $endOfCentralDirectory = "PK\x05\x06" . pack(
            'vvvvVVv',
            0,
            0,
            count($entries),
            count($entries),
            strlen($centralData),
            $offset,
            0
        );

        return $localData . $centralData . $endOfCentralDirectory;
    }

    private static function extractLocalEntry(string $archive, int $offset, int $uncompressedLength): ?string
    {
        if (substr($archive, $offset, 4) !== "PK\x03\x04") {
            return null;
        }

        $header = unpack(
            'vversion/vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vuncompressed/vnameLength/vextraLength',
            substr($archive, $offset + 4, 26)
        );

        if ($header === false) {
            return null;
        }

        $dataOffset = $offset + 30 + $header['nameLength'] + $header['extraLength'];
        $raw = substr($archive, $dataOffset, $header['compressed']);

        if ($header['method'] === 0) {
            return $raw;
        }

        if ($header['method'] !== 8) {
            return null;
        }

        $uncompressed = gzinflate($raw, max($uncompressedLength, 1) + 1);

        return $uncompressed === false ? null : $uncompressed;
    }

    /**
     * @return array{0: int, 1: int}|null
     */
    private static function findCentralDirectory(string $archive): ?array
    {
        $searchFrom = max(0, strlen($archive) - 66_000);
        $position = strrpos(substr($archive, $searchFrom), "PK\x05\x06");

        if ($position === false) {
            return null;
        }

        $position += $searchFrom;

        $end = unpack('vdisk/vcentralDisk/vdiskEntries/ventries/Vsize/Voffset/vcommentLength', substr($archive, $position + 4, 18));

        if ($end === false) {
            return null;
        }

        return [(int) $end['entries'], (int) $end['offset']];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private static function dosTimestamp(): array
    {
        $now = getdate();

        $time = (($now['hours'] & 0x1F) << 11)
            | (($now['minutes'] & 0x3F) << 5)
            | ((int) ($now['seconds'] / 2) & 0x1F);

        $year = max(1980, (int) $now['year']);
        $date = ((($year - 1980) & 0x7F) << 9)
            | (($now['mon'] & 0x0F) << 5)
            | ($now['mday'] & 0x1F);

        return [$time, $date];
    }
}
