<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

use App\Query;
use mysqli;

/**
 * Reads one voucher, as VoucherStore and the screens that change vouchers
 * need it. A type and number can have more than one header (annulled ones,
 * and duplicates the legacy screens left); the active one (`estado = '1'`)
 * is the voucher. Reports read the tables on their own.
 */
final class ComprobanteReader
{
    /**
     * The payments of agreements number their reversals (type 2034) on their
     * own, so the one with a payment's number is of another payment.
     */
    private const int AGREEMENT_PAYMENT = 34;

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The active header, null when there is none.
     */
    public function activeHeader(ComprobanteKey $key): ?CabeceraComprobante
    {
        $row = Query::select(
            $this->connection,
            "SELECT numerotipo, tipo_comp, fecha, concepto, estado FROM comprobante_cab
              WHERE tipo_comp = ? AND numerotipo = ? AND estado = '1' ORDER BY id_comp LIMIT 1",
            [$key->type, $key->number],
        )[0] ?? null;

        return $row === null ? null : CabeceraComprobante::fromRow($row);
    }

    public function activeHeaderExists(ComprobanteKey $key): bool
    {
        return $this->activeHeader($key) !== null;
    }

    /**
     * Whether the voucher still counts: it is active and no reversal voucher
     * of its own offsets it.
     */
    public function stands(ComprobanteKey $key): bool
    {
        return $this->activeHeaderExists($key)
            && ($key->type === self::AGREEMENT_PAYMENT || ! $this->activeHeaderExists($key->reversal()));
    }

    /**
     * Whether any line of the voucher belongs to a closed bank reconciliation
     * (`comprobante_det.conciliacion_cierre`).
     */
    public function isInClosedReconciliation(ComprobanteKey $key): bool
    {
        return Query::select(
            $this->connection,
            'SELECT 1 FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? AND conciliacion_cierre IS NOT NULL LIMIT 1',
            [$key->type, $key->number],
        ) !== [];
    }

    /**
     * The dates of every header of the type and number, whatever its status,
     * as a write that replaces them touches them all.
     *
     * @return list<string> Y-m-d
     */
    public function headerDates(ComprobanteKey $key): array
    {
        $rows = Query::select(
            $this->connection,
            'SELECT DISTINCT fecha FROM comprobante_cab WHERE tipo_comp = ? AND numerotipo = ?',
            [$key->type, $key->number],
        );

        return array_values(array_map(fn (array $row): string => (string) $row['fecha'], $rows));
    }

    /**
     * The voucher's lines in the order they were written, with their stored
     * columns and no display names.
     *
     * @return list<ComprobanteLine>
     */
    public function lines(ComprobanteKey $key): array
    {
        $rows = Query::select(
            $this->connection,
            'SELECT cuenta, tercero, centrocosto, detalle, CAST(valdebito AS CHAR) AS valdebito, CAST(valcredito AS CHAR) AS valcredito,
                    cheque, numacti, cantarticulo, bodega_ubicacion, cedula_catastral
               FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? ORDER BY id_det',
            [$key->type, $key->number],
        );

        return array_map(fn (array $row): ComprobanteLine => new ComprobanteLine(
            (string) $row['cuenta'],
            (string) $row['tercero'],
            (string) $row['centrocosto'],
            (string) $row['detalle'],
            (string) $row['valdebito'],
            (string) $row['valcredito'],
            cheque: (string) $row['cheque'],
            assetNumber: (float) $row['numacti'],
            quantity: (float) $row['cantarticulo'],
            warehouseLocation: $row['bodega_ubicacion'] === null ? null : (string) $row['bodega_ubicacion'],
            cadastralCode: (string) $row['cedula_catastral'],
        ), $rows);
    }

    /**
     * The highest number of the type, 0 with none. With $lock the type's
     * headers stay locked until the transaction ends, so the next number is
     * taken once.
     */
    public function lastNumber(int $type, bool $lock = false): int
    {
        $row = Query::select(
            $this->connection,
            'SELECT MAX(numerotipo) AS last_number FROM comprobante_cab WHERE tipo_comp = ?'.($lock ? ' FOR UPDATE' : ''),
            [$type],
        )[0] ?? null;

        return (int) ($row['last_number'] ?? 0);
    }
}
