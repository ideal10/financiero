<?php

declare(strict_types=1);

namespace App\Storage;

use RuntimeException;
use Throwable;

/**
 * A rejected path or a failed storage operation, with the zone, operation
 * and logical path it concerns.
 */
final class StorageException extends RuntimeException
{
    public static function invalidPath(string $path, string $reason): self
    {
        return new self(sprintf('Invalid storage path "%s": %s', self::printable($path), $reason));
    }

    public static function operationFailed(Zone $zone, string $operation, string $path, ?Throwable $previous = null): self
    {
        $detail = $previous === null ? '' : ': '.$previous->getMessage();

        return new self(sprintf('Storage %s failed on %s:%s%s', $operation, $zone->value, $path, $detail), 0, $previous);
    }

    /**
     * $path with control bytes escaped, so a hostile path can't forge log lines.
     */
    private static function printable(string $path): string
    {
        return addcslashes($path, "\0..\37\177");
    }
}
