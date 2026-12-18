<?php

declare(strict_types=1);

namespace Modules\Contabilidad\DestinoCompra;

use App\Pagination;
use Illuminate\Database\Connection;

/**
 * The budget commitments (RP: `ccpetrp`, `ccpetrp_detalle`) Radicar destino
 * de compra › Crear files a purchase destination for: the picker of the RPs
 * still to file, one RP's header and its budget lines, and the checks that
 * keep an RP out of the screen (payroll, payment orders).
 *
 * Every value is text, as the legacy screen received it; a column the
 * database leaves NULL stays null.
 */
final class RpRepository
{
    /** The third party's company name, or the parts of their name when they have none. */
    private const string THIRD_PARTY_NAME = "CASE
            WHEN t.razonsocial IS NULL OR TRIM(t.razonsocial) = ''
            THEN TRIM(CONCAT_WS(' ', NULLIF(TRIM(t.nombre1), ''), NULLIF(TRIM(t.nombre2), ''), NULLIF(TRIM(t.apellido1), ''), NULLIF(TRIM(t.apellido2), '')))
            ELSE TRIM(t.razonsocial)
        END";

    /**
     * The RPs of the CDP fiscal year that can still be filed: active
     * movements 201 with a balance, without a filing that is not annulled,
     * and not from payroll.
     */
    private const string PICKER_FROM = "FROM ccpetrp AS rp
            LEFT JOIN ccpetdc AS dc
                ON rp.consvigencia = dc.consvigencia AND rp.vigenciacdp = dc.vigencia AND dc.estado <> 'N'
            LEFT JOIN hum_nom_cdp_rp AS hnr
                ON rp.consvigencia = hnr.rp AND rp.vigencia = hnr.vigencia
            LEFT JOIN terceros AS t
                ON rp.tercero = t.cedulanit
            WHERE rp.vigenciacdp = ?
                AND rp.estado = 'S'
                AND rp.tipo_mov = '201'
                AND ROUND(rp.saldo, 2) > 0
                AND dc.consvigencia IS NULL
                AND dc.vigencia IS NULL
                AND hnr.rp IS NULL";

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * One page of the RPs the picker lists, in RP order. The text is looked
     * for in the RP number and description, the third party's document and
     * their names.
     *
     * @param  int|null  $perPage  null lists every RP
     * @return array{rows: list<array{number: string, description: string, fiscal_year: string, date: string, value: string, third_party: string, third_party_name: string|null}>, pagination: Pagination}
     */
    public function pickable(string $cdpFiscalYear, string $text, int $page, ?int $perPage): array
    {
        $parameters = [$cdpFiscalYear];
        $search = '';
        if ($text !== '') {
            $search = " AND (CONCAT_WS(' ', rp.consvigencia, rp.detalle) LIKE ?
                    OR rp.tercero LIKE ?
                    OR t.cedulanit LIKE ?
                    OR t.razonsocial LIKE ?
                    OR CONCAT_WS(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2) LIKE ?)";
            array_push($parameters, ...array_fill(0, 5, '%'.$text.'%'));
        }

        $total = (int) ($this->select('SELECT COUNT(*) AS total '.self::PICKER_FROM.$search, $parameters)[0]['total'] ?? 0);
        $pagination = new Pagination($total, $page, $perPage);
        $limit = $perPage === null ? '' : " LIMIT {$pagination->offset()}, {$perPage}";
        $rows = $this->select(
            'SELECT CAST(rp.consvigencia AS CHAR) AS consvigencia, rp.detalle, rp.vigencia, rp.fecha, CAST(rp.valor AS CHAR) AS valor, rp.tercero, '
                .self::THIRD_PARTY_NAME.' AS nombre_tercero '
                .self::PICKER_FROM.$search
                ." ORDER BY rp.consvigencia ASC{$limit}",
            $parameters,
        );

        return [
            'rows' => array_map(fn (array $row): array => [
                'number' => (string) $row['consvigencia'],
                'description' => (string) $row['detalle'],
                'fiscal_year' => (string) $row['vigencia'],
                'date' => (string) $row['fecha'],
                'value' => (string) $row['valor'],
                'third_party' => (string) $row['tercero'],
                'third_party_name' => self::nullableText($row['nombre_tercero']),
            ], $rows),
            'pagination' => $pagination,
        ];
    }

    /**
     * The movement 201 of an RP of a fiscal year, with its third party, the
     * purpose of its CDP (its own description when the CDP has none) and the
     * contract registered for that CDP.
     *
     * @return array{number: string, fiscal_year: string, date: string, cdp_fiscal_year: string, contract: string, cdp: string, third_party: string, third_party_name: string|null, purpose: string, value: string, balance: string, status: string, movement: string, contract_record: string, secop_url: string}|null
     */
    public function find(int $number, string $fiscalYear): ?array
    {
        $row = $this->select(
            "SELECT CAST(rp.consvigencia AS CHAR) AS consvigencia, rp.vigencia, rp.fecha, rp.vigenciacdp, rp.contrato,
                    CAST(rp.idcdp AS CHAR) AS idcdp, rp.tercero, ".self::THIRD_PARTY_NAME." AS nombre_tercero,
                    COALESCE(NULLIF(TRIM(cdp.objeto), ''), rp.detalle) AS objeto,
                    CAST(rp.valor AS CHAR) AS valor, CAST(rp.saldo AS CHAR) AS saldo, rp.estado, rp.tipo_mov,
                    CAST(COALESCE(rc.id, '') AS CHAR) AS id_registro_contrato, COALESCE(rc.secop_url, '') AS secop_url
               FROM ccpetrp AS rp
               LEFT JOIN terceros AS t ON rp.tercero = t.cedulanit
               LEFT JOIN ccpetcdp AS cdp
                    ON rp.idcdp = cdp.consvigencia AND rp.vigenciacdp = cdp.vigencia AND cdp.tipo_mov = '201'
               LEFT JOIN ccp_registro_contrato AS rc
                    ON rp.idcdp = rc.cdp AND rp.vigenciacdp = rc.vigencia AND rc.estado <> 'N'
              WHERE rp.consvigencia = ? AND rp.vigencia = ? AND rp.tipo_mov = '201'
              LIMIT 1",
            [$number, $fiscalYear],
        )[0] ?? null;

        if ($row === null) {
            return null;
        }

        return [
            'number' => (string) $row['consvigencia'],
            'fiscal_year' => (string) $row['vigencia'],
            'date' => (string) $row['fecha'],
            'cdp_fiscal_year' => (string) $row['vigenciacdp'],
            'contract' => (string) $row['contrato'],
            'cdp' => (string) $row['idcdp'],
            'third_party' => (string) $row['tercero'],
            'third_party_name' => self::nullableText($row['nombre_tercero']),
            'purpose' => (string) $row['objeto'],
            'value' => (string) $row['valor'],
            'balance' => (string) $row['saldo'],
            'status' => (string) $row['estado'],
            'movement' => (string) $row['tipo_mov'],
            'contract_record' => (string) $row['id_registro_contrato'],
            'secop_url' => (string) $row['secop_url'],
        ];
    }

    /**
     * The budget lines of an RP with a value, with the names of their codes
     * in the latest version of the budget chart.
     *
     * @return list<Rubro>
     */
    public function lines(int $number, string $fiscalYear): array
    {
        $rows = $this->select(
            'SELECT CAST(det.id_cdpdetalle AS CHAR) AS id_cdpdetalle, det.cuenta, det.productoservicio, det.fuente,
                    CAST(det.valor AS CHAR) AS valor, det.estado, det.indicador_producto, det.medio_pago,
                    det.codigo_vigenciag, COALESCE(det.codigo_politicap, \'\') AS codigo_politicap, det.bpim,
                    det.seccion_presupuestal, SUBSTR(det.indicador_producto, 1, 2) AS codigo_sector, '
                .Rubro::NAMES.'
               FROM ccpetrp_detalle AS det
               LEFT JOIN ccpet_vigenciadelgasto AS vg ON det.codigo_vigenciag = vg.codigo '
                .Rubro::joins("SUBSTR(det.indicador_producto, 1, 2) = sec.codigo AND det.indicador_producto != ''").'
              WHERE det.consvigencia = ? AND det.vigencia = ? AND det.tipo_mov = \'201\' AND det.valor > 0
              GROUP BY det.id_cdpdetalle',
            [$this->budgetChartVersion(), $number, $fiscalYear],
        );

        return array_map(Rubro::fromRow(...), $rows);
    }

    /**
     * Whether payroll (`hum_nom_cdp_rp`) uses the RP.
     */
    public function isPayroll(int $number, string $fiscalYear): bool
    {
        return (bool) $this->select(
            'SELECT EXISTS(SELECT 1 FROM hum_nom_cdp_rp WHERE rp = ? AND vigencia = ?) AS nomina',
            [$number, $fiscalYear],
        )[0]['nomina'];
    }

    /**
     * Whether an active or paid payment order (`tesoordenpago`) uses the RP.
     */
    public function hasPaymentOrders(string $number, string $fiscalYear): bool
    {
        return (bool) $this->select(
            "SELECT EXISTS(SELECT 1 FROM tesoordenpago WHERE id_rp = ? AND vigencia = ? AND estado IN ('S', 'P')) AS ordenes",
            [$number, $fiscalYear],
        )[0]['ordenes'];
    }

    /**
     * The latest version of the budget chart (`cuentasccpet`), which names
     * the budget accounts.
     */
    public function budgetChartVersion(): string
    {
        $row = $this->db->table('cuentasccpet')->selectRaw('MAX(version) AS version')->get()->first();

        return (string) ($row->version ?? '');
    }

    /**
     * The long picker and detail queries are kept as the SQL the legacy
     * screen ran.
     *
     * @param  list<scalar|null>  $parameters
     * @return list<array<string, mixed>>
     */
    private function select(string $sql, array $parameters = []): array
    {
        return array_map(fn (object $row): array => (array) $row, $this->db->select($sql, $parameters));
    }

    private static function nullableText(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
