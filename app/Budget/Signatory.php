<?php

declare(strict_types=1);

namespace App\Budget;

/**
 * A person who signs a budget document, with the position printed under the
 * signature line and, optionally, the image of their scanned signature
 * printed above it.
 */
final readonly class Signatory
{
    public function __construct(
        public string $name,
        public string $position,
        public ?string $signatureImage = null,
    ) {
    }

    /**
     * A signer as the document signatures record them for a printed
     * document (`adm_documentos_firmados_det`, as getFirmaPdf() returns its
     * rows), in capitals.
     *
     * @param  array{nombre?: ?string, cargo?: ?string}  $row
     */
    public static function fromSignedDocumentRow(array $row): self
    {
        return new self(mb_strtoupper(trim((string) ($row['nombre'] ?? ''))), mb_strtoupper(trim((string) ($row['cargo'] ?? ''))));
    }
}
