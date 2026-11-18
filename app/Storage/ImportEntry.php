<?php

declare(strict_types=1);

namespace App\Storage;

/**
 * What the importer did, or would do, with one file of a legacy clone.
 */
final readonly class ImportEntry
{
    public const string COPY = 'copy';

    public const string UNCHANGED = 'unchanged';

    public const string CONFLICT = 'conflict';

    public const string SKIP = 'skip';

    /**
     * @param  string  $path  the file's path relative to the clone root
     * @param  string  $action  one of the constants above
     * @param  string|null  $reason  why it was skipped or conflicted
     * @param  string|null  $sha256  the source file's checksum, when read
     */
    public function __construct(
        public string $path,
        public ?Zone $zone,
        public string $action,
        public int $bytes,
        public ?string $reason = null,
        public ?string $sha256 = null,
    ) {
    }
}
