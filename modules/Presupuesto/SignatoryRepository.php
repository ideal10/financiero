<?php

declare(strict_types=1);

namespace Modules\Presupuesto;

use App\Query;
use mysqli;
use App\Pdf\Signatory;

/**
 * Reads who signs each budget document type in a fiscal year (`pptofirmas`):
 * every configured position resolves to the active third party holding it
 * (`planestructura_terceros`), or to the beneficiary for position 0.
 */
final class SignatoryRepository
{
    /** The `pptofirmas.id_comprobante` of budget transfers. */
    public const int TRANSFER = 6;

    private const string BENEFICIARY_POSITION = '0';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  string  $beneficiaryId  the document (cedulanit) of the
     *                                 beneficiary, for position 0
     * @return list<Signatory>
     */
    public function forDocument(int $documentType, string $fiscalYear, string $beneficiaryId = ''): array
    {
        $positions = Query::select(
            $this->connection,
            'SELECT id_cargo FROM pptofirmas WHERE id_comprobante = ? AND vigencia = ?',
            [$documentType, $fiscalYear],
        );

        $signatories = [];
        foreach ($positions as $position) {
            $positionId = (string) $position['id_cargo'];

            $signatories[] = $positionId === self::BENEFICIARY_POSITION
                ? new Signatory($this->thirdPartyName($beneficiaryId), 'BENEFICIARIO')
                : $this->holderOf($positionId);
        }

        return $signatories;
    }

    private function holderOf(string $positionId): Signatory
    {
        $row = Query::select(
            $this->connection,
            "SELECT t.cedulanit, c.nombrecargo
               FROM planestructura_terceros t
               LEFT JOIN planaccargos c ON c.codcargo = t.codcargo
              WHERE t.codcargo = ? AND t.estado = 'S'
              LIMIT 1",
            [$positionId],
        )[0] ?? [];

        return new Signatory(
            $this->thirdPartyName((string) ($row['cedulanit'] ?? '')),
            (string) ($row['nombrecargo'] ?? ''),
        );
    }

    private function thirdPartyName(string $documentId): string
    {
        if ($documentId === '') {
            return '';
        }

        $row = Query::select(
            $this->connection,
            'SELECT nombre1, nombre2, apellido1, apellido2, razonsocial FROM terceros WHERE cedulanit = ? LIMIT 1',
            [$documentId],
        )[0] ?? [];

        $parts = array_filter(
            array_map(fn (mixed $part): string => trim((string) $part), $row),
            fn (string $part): bool => $part !== '',
        );

        return implode(' ', $parts);
    }
}
