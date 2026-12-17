<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use Modules\Contabilidad\LegacyNames;
use App\Query;
use Modules\Tesoreria\RecaudoPorClasificar\CollectionCatalog;
use DateTimeImmutable;
use DateTimeZone;
use mysqli;

/**
 * Reads what the identification screens read: the collections waiting to be
 * identified (teso-sinidentificar-ventana.php), the collection picked
 * (teso-identificar.php) and the saved identifications
 * (teso-buscaidentificar.php, teso-editaidentificar.php).
 */
final class IdentificationRepository
{
    private readonly LegacyNames $names;

    private readonly CollectionCatalog $catalog;

    public function __construct(private readonly mysqli $connection)
    {
        $this->names = new LegacyNames($connection);
        $this->catalog = new CollectionCatalog($connection);
    }

    /**
     * The number the next identification's voucher takes, as the legacy
     * screen computed it: the largest identification number plus one.
     */
    public function nextNumber(): int
    {
        return (int) (Query::select($this->connection, 'SELECT MAX(id) AS id FROM tesoidentificar')[0]['id'] ?? 0) + 1;
    }

    /**
     * The collections waiting to be identified (estado S), newest first, as
     * the picker listed them: whatever their movement, and those whose number
     * and concept (joined by a space) contain the term as typed.
     *
     * @return list<array{number: string, date: string, fiscal_year: string, concept: string, value: float}>
     */
    public function pending(string $term = ''): array
    {
        $condition = '';
        $parameters = [];
        if ($term !== '') {
            $condition = " AND CONCAT_WS(' ', id_recaudo, concepto) LIKE ?";
            $parameters[] = '%'.$term.'%';
        }

        return array_map(fn (array $row): array => [
            'number' => $this->number($row['id_recaudo']),
            'date' => (string) $row['fecha'],
            'fiscal_year' => (string) $row['vigencia'],
            'concept' => (string) $row['concepto'],
            'value' => (float) $row['valortotal'],
        ], Query::select(
            $this->connection,
            "SELECT id_recaudo, fecha, vigencia, concepto, CAST(valortotal AS CHAR) AS valortotal FROM tesosinidentificar WHERE estado = 'S'".$condition.' ORDER BY id_recaudo DESC',
            $parameters,
        ));
    }

    /**
     * The collection as the Identificar page loaded it once it was picked,
     * or null when there is none with that number. As on that page:
     * - the taxpayer and the cost center are those of the collection's last
     *   row (its reversal when it has one);
     * - the lines are every row of `tesosinidentificar_det` of the number,
     *   whatever their movement and status;
     * - the voucher's bank account is the `cuenta` of the bank account whose
     *   number is the collection's (of any status, the last one when there
     *   are several), or the collection's own number when it has none;
     * - the holder, the number at the bank and the names are those of the
     *   active bank account (with a holder in `terceros`) of that `cuenta`.
     */
    public function collection(string $number): ?CollectionToIdentify
    {
        $headers = Query::select(
            $this->connection,
            'SELECT id_recaudo, fecha, vigencia, ncuentaban, concepto, tercero, cc FROM tesosinidentificar WHERE id_recaudo = ? ORDER BY tipo_mov',
            [$number],
        );
        if ($headers === []) {
            return null;
        }
        $header = $headers[array_key_last($headers)];

        $accounts = Query::select(
            $this->connection,
            'SELECT TB2.cuenta FROM tesosinidentificar TB1, tesobancosctas TB2 WHERE TB2.ncuentaban = TB1.ncuentaban AND TB1.id_recaudo = ? ORDER BY TB1.tipo_mov, TB2.cuenta',
            [$number],
        );
        $bankAccount = $accounts === [] ? (string) $header['ncuentaban'] : (string) $accounts[array_key_last($accounts)]['cuenta'];

        $banks = Query::select(
            $this->connection,
            "SELECT TB2.tercero, TB2.ncuentaban, TB2.tipo, TB1.razonsocial, TB3.nombre
               FROM tesobancosctas TB2
               JOIN terceros TB1 ON TB1.cedulanit = TB2.tercero
               LEFT JOIN cuentasnicsp TB3 ON TB3.cuenta = TB2.cuenta
              WHERE TB2.estado = 'S' AND TB2.cuenta = ?
              ORDER BY TB2.cuenta",
            [$bankAccount],
        );
        $bank = $banks === [] ? [] : $banks[array_key_last($banks)];

        $costCenter = (string) $header['cc'];
        $thirdParty = (string) $header['tercero'];

        return new CollectionToIdentify(
            $this->number($header['id_recaudo']),
            (string) $header['fecha'],
            (string) $header['vigencia'],
            (string) $header['concepto'],
            $thirdParty,
            $this->names->thirdParty($thirdParty),
            $costCenter,
            (string) (Query::select($this->connection, 'SELECT nombre FROM centrocosto WHERE id_cc = ? LIMIT 1', [$costCenter])[0]['nombre'] ?? ''),
            $bankAccount,
            (string) ($bank['ncuentaban'] ?? ''),
            (string) ($bank['tercero'] ?? ''),
            (string) ($bank['razonsocial'] ?? ''),
            (string) ($bank['nombre'] ?? ''),
            (string) ($bank['tipo'] ?? ''),
            array_map(fn (array $row): IdentificationLine => new IdentificationLine(
                (string) $row['ingreso'],
                $this->catalog->incomeName((string) $row['ingreso']),
                (string) $row['valor'],
            ), Query::select(
                $this->connection,
                'SELECT ingreso, CAST(valor AS CHAR) AS valor FROM tesosinidentificar_det WHERE id_recaudo = ? ORDER BY id_det',
                [$number],
            )),
        );
    }

    /**
     * The identifications that match, newest number first, whatever their
     * movement and status. Without any filter, none, as the legacy screen
     * asked for one. A number saved twice (the creation and a reversal row)
     * is listed once, by its first row, as the legacy GROUP BY did.
     *
     * @return list<array{number: string, collection: string, date: string, concept: string, third_party: string, third_party_name: string, value: float, status: string}>
     */
    public function search(IdentificationSearch $search): array
    {
        if (! $search->hasFilter()) {
            return [];
        }

        $conditions = ['id > -1'];
        $parameters = [];
        if ($search->number !== '') {
            $conditions[] = 'id LIKE ?';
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

        $found = [];
        foreach (Query::select(
            $this->connection,
            'SELECT id, idcomp, fecha, concepto, tercero, CAST(valortotal AS CHAR) AS valortotal, estado FROM tesoidentificar WHERE '.implode(' AND ', $conditions).' ORDER BY id DESC, estado, tipo_mov',
            $parameters,
        ) as $row) {
            $found[(string) $row['id']] ??= [
                'number' => (string) $row['id'],
                'collection' => (string) $row['idcomp'],
                'date' => (string) $row['fecha'],
                'concept' => (string) $row['concepto'],
                'third_party' => (string) $row['tercero'],
                'third_party_name' => $this->names->thirdParty((string) $row['tercero']),
                'value' => (float) $row['valortotal'],
                'status' => (string) $row['estado'],
            ];
        }

        return array_values($found);
    }

    /**
     * The identifications before and after this number, for the arrows of the
     * Ver screen, or null at either end.
     *
     * @return array{previous: ?string, next: ?string}
     */
    public function neighbors(string $number): array
    {
        $row = Query::select(
            $this->connection,
            "SELECT (SELECT MAX(id) FROM tesoidentificar WHERE tipo_mov = '201' AND id < ?) AS previous,
                    (SELECT MIN(id) FROM tesoidentificar WHERE tipo_mov = '201' AND id > ?) AS next",
            [$number, $number],
        )[0];

        return [
            'previous' => $row['previous'] === null ? null : (string) $row['previous'],
            'next' => $row['next'] === null ? null : (string) $row['next'],
        ];
    }

    /**
     * The identification as the Ver screen showed it, or null when it does
     * not exist. The bank is read from the active account with its number,
     * as the screen did.
     */
    public function find(string $number): ?IdentificationDetail
    {
        $header = Query::select(
            $this->connection,
            "SELECT id, idcomp, fecha, vigencia, ncuentaban, concepto, tercero, cc, estado FROM tesoidentificar WHERE id = ? AND tipo_mov = '201' ORDER BY estado LIMIT 1",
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

        $costCenter = (string) $header['cc'];
        $thirdParty = (string) $header['tercero'];

        return new IdentificationDetail(
            (string) $header['id'],
            (string) $header['idcomp'],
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
            array_map(fn (array $row): array => [
                'code' => (string) $row['ingreso'],
                'name' => $this->catalog->incomeName((string) $row['ingreso']),
                'value' => (string) $row['valor'],
            ], Query::select(
                $this->connection,
                "SELECT ingreso, CAST(valor AS CHAR) AS valor FROM tesoidentificar_det WHERE id_identificar = ? AND tipo_mov = '201' ORDER BY id",
                [$number],
            )),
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
