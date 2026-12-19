<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Tercero;

/**
 * A row of the third-party search.
 */
final readonly class TerceroEncontrado
{
    public function __construct(
        public int $id,
        public string $document,
        public string $companyName,
        public string $name,
        public string $status,
    ) {
    }

    /**
     * @return array{id: int, document: string, companyName: string, name: string, status: string}
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
