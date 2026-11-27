<?php

namespace App\Support\Files;

use ZipArchive;

/**
 * B3 / B9 (ADR-0017): looks inside an OOXML (zip) container WITHOUT extracting it, so a file
 * can be refused before PhpSpreadsheet (or anything else) inflates it.
 */
final class ZipContainer
{
    /** Total uncompressed size of the entries, or null when the file is not a zip. */
    public static function uncompressedBytes(string $path): ?int
    {
        $zip = self::open($path);
        if ($zip === null) {
            return null;
        }

        try {
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $total += $stat === false ? 0 : (int) $stat['size'];
            }

            return $total;
        } finally {
            $zip->close();
        }
    }

    /** True when the zip is over $maxBytes once inflated. Non-zip files are never "too large". */
    public static function expandsOver(string $path, int $maxBytes): bool
    {
        $bytes = self::uncompressedBytes($path);

        return $bytes !== null && $bytes > $maxBytes;
    }

    /**
     * Entry names of the zip (empty when not a zip).
     *
     * @return list<string>
     */
    public static function entries(string $path): array
    {
        $zip = self::open($path);
        if ($zip === null) {
            return [];
        }

        try {
            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if ($name !== false) {
                    $names[] = $name;
                }
            }

            return $names;
        } finally {
            $zip->close();
        }
    }

    private static function open(string $path): ?ZipArchive
    {
        if (! is_file($path)) {
            return null;
        }
        $zip = new ZipArchive;

        return $zip->open($path, ZipArchive::RDONLY) === true ? $zip : null;
    }
}
