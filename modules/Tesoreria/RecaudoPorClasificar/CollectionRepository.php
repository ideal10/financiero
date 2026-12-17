<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

use Modules\Contabilidad\LegacyNames;
use App\Query;
use DateTimeImmutable;
use DateTimeZone;
use mysqli;

/**
 * Reads unclassified collections (`tesosinidentificar`, movement 201) as
 * teso-buscasinidentificar.php and teso-editasinidentificar.php did.
 */
final class CollectionRepository
{
    private readonly LegacyNames $names;

    private readonly CollectionCatalog $catalog;

    public function __construct(private readonly mysqli $connection)
    {
        $this->names = new LegacyNames($connection);
        $this->catalog = new CollectionCatalog($connection);
    }

    /**
     * The collections that match, newest number first. Without any filter,
     * none, as the legacy screen asked for one.
     *
     * @return list<array{number: string, date: string, concept: string, third_party: string, third_party_name: string, value: float, status: string}>
     */
    public function search(CollectionSearch $search): array
    {
        if (! $search->hasFilter()) {
            return [];
        }

        $conditions = ["id_recaudo > -1 AND tipo_mov = '201'"];
        $parameters = [];
        if ($search->number !== '') {
            $conditions[] = 'id_recaudo LIKE ?';
            $parameters[] = $search->number;
        }
        if ($search->concept !== '') {
            $conditions[] = 'concepto LIKE ?';
            $parameters[] = $search->concept;
        }
        $period = $search->period((new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d'));
        if ($period !== null) {
            $conditions[] = 'fecha BETWEEN ? AND ?';
            $parameters[] = $period['from'];
            $parameters[] = $period['to'];
        }

        return array_map(fn (array $row): array => [
            'number' => $this->number($row['id_recaudo']),
            'date' => (string) $row['fecha'],
            'concept' => (string) $row['concepto'],
            'third_party' => (string) $row['tercero'],
            'third_party_name' => $this->names->thirdParty((string) $row['tercero']),
            'value' => (float) $row['valortotal'],
            'status' => (string) $row['estado'],
        ], Query::select(
            $this->connection,
            'SELECT id_recaudo, fecha, concepto, tercero, CAST(valortotal AS CHAR) AS valortotal, estado FROM tesosinidentificar WHERE '.implode(' AND ', $conditions).' ORDER BY id_recaudo DESC',
            $parameters,
        ));
    }

    /**
     * The collections before and after this number, for the arrows of the
     * Ver screen, or null at either end.
     *
     * @return array{previous: ?string, next: ?string}
     */
    public function neighbors(string $number): array
    {
        $row = Query::select(
            $this->connection,
            "SELECT (SELECT MAX(id_recaudo) FROM tesosinidentificar WHERE tipo_mov = '201' AND id_recaudo < ?) AS previous,
                    (SELECT MIN(id_recaudo) FROM tesosinidentificar WHERE tipo_mov = '201' AND id_recaudo > ?) AS next",
            [$number, $number],
        )[0];

        return [
            'previous' => $row['previous'] === null ? null : $this->number($row['previous']),
            'next' => $row['next'] === null ? null : $this->number($row['next']),
        ];
    }

    /**
     * The collection as the Ver screen showed it, or null when it does not
     * exist. The bank is read from the active account with its number, as
     * the screen did; the vigencia is the collection's own, not the user's.
     * The identification of the collection is added, to link to it.
     */
    public function find(string $number): ?CollectionDetail
    {
        $header = Query::select(
            $this->connection,
            "SELECT id_recaudo, fecha, vigencia, ncuentaban, concepto, tercero, cc, estado FROM tesosinidentificar WHERE id_recaudo = ? AND tipo_mov = '201' LIMIT 1",
            [$number],
        )[0] ?? null;
        if ($header === null) {
            return null;
        }

        $bank = Query::select(
            $this->connection,
            "SELECT TB3.nombre, TB2.cuenta FROM terceros TB1, tesobancosctas TB2, cuentasnicsp TB3
              WHERE TB2.tercero = TB1.cedulanit AND TB2.estado = 'S' AND TB3.cuenta = TB2.cuenta AND TB2.ncuentaban = ? LIMIT 1",
            [(string) $header['ncuentaban']],
        )[0] ?? [];

        $lines = array_map(fn (array $row): array => [
            'code' => (string) $row['ingreso'],
            'name' => $this->catalog->incomeName((string) $row['ingreso']),
            'value' => (string) $row['valor'],
        ], Query::select(
            $this->connection,
            "SELECT ingreso, CAST(valor AS CHAR) AS valor FROM tesosinidentificar_det WHERE id_recaudo = ? AND tipo_mov = '201' ORDER BY id_det",
            [$number],
        ));

        $costCenter = (string) $header['cc'];
        $voucher = Query::select($this->connection, 'SELECT comprobante FROM tesoidentidicadoscont WHERE id_identificado = ?', [$number])[0]['comprobante'] ?? null;
        $manual = CollectionDetail::manualState((string) $header['estado'], $voucher === null ? null : (string) $voucher);
        $thirdParty = (string) $header['tercero'];
        $identification = Query::select(
            $this->connection,
            "SELECT id FROM tesoidentificar WHERE idcomp = ? AND tipo_mov = '201' ORDER BY estado = 'S' DESC, id DESC LIMIT 1",
            [$number],
        )[0]['id'] ?? null;

        return new CollectionDetail(
            $this->number($header['id_recaudo']),
            (string) $header['fecha'],
            (string) $header['vigencia'],
            (string) $header['estado'],
            (string) $header['concepto'],
            $thirdParty,
            $this->names->thirdParty($thirdParty),
            $costCenter,
            (string) (Query::select($this->connection, 'SELECT nombre FROM centrocosto WHERE id_cc = ? LIMIT 1', [$costCenter])[0]['nombre'] ?? ''),
            (string) $header['ncuentaban'],
            (string) ($bank['nombre'] ?? ''),
            (string) ($bank['cuenta'] ?? ''),
            $lines,
            $manual['mode'],
            $manual['voucher'],
            $identification === null ? null : (string) $identification,
        );
    }

    /**
     * The FLOAT ids as the legacy screens printed them (1 rather than 1.0).
     */
    private function number(mixed $value): string
    {
        return (string) (int) round((float) $value);
    }
}
