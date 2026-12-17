<?php

declare(strict_types=1);

namespace Modules\Presupuesto;

use App\Pdf\Signatory;
use Illuminate\Database\Connection;

/**
 * Reads who signs each budget document type in a fiscal year (`pptofirmas`):
 * every configured position resolves to the active third party holding it
 * (`planestructura_terceros`), or to the beneficiary for position 0. Every
 * query goes through the query builder.
 */
final class FirmanteRepository
{
    /** The `pptofirmas.id_comprobante` of budget transfers. */
    public const int TRANSFER = 6;

    private const string BENEFICIARY_POSITION = '0';

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @param  string  $beneficiaryId  the document (cedulanit) of the
     *                                 beneficiary, for position 0
     * @return list<Signatory>
     */
    public function forDocument(int $documentType, string $fiscalYear, string $beneficiaryId = ''): array
    {
        $positions = $this->db->table('pptofirmas')
            ->select('id_cargo')
            ->where('id_comprobante', $documentType)
            ->where('vigencia', $fiscalYear)
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();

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
        $row = (array) $this->db->table('planestructura_terceros as t')
            ->select('t.cedulanit', 'c.nombrecargo')
            ->leftJoin('planaccargos as c', 'c.codcargo', '=', 't.codcargo')
            ->where('t.codcargo', $positionId)
            ->where('t.estado', 'S')
            ->limit(1)
            ->first();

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

        $row = (array) $this->db->table('terceros')
            ->select('nombre1', 'nombre2', 'apellido1', 'apellido2', 'razonsocial')
            ->where('cedulanit', $documentId)
            ->limit(1)
            ->first();

        $parts = array_filter(
            array_map(fn (mixed $part): string => trim((string) $part), $row),
            fn (string $part): bool => $part !== '',
        );

        return implode(' ', $parts);
    }
}
