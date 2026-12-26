<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LegalizacionComision;

use App\Query;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionCatalog;
use mysqli;

/**
 * Lo que se puede elegir al legalizar: las obligaciones de comisión por
 * legalizar y los conceptos contables de legalización (`conceptoscontables`,
 * módulo 4, tipo LE; Contabilidad › Programación contable › Tesorería), con las
 * cuentas del comprobante.
 *
 * Una obligación se ofrece como antes: movimiento 201, marcada como comisión, sin
 * reversar (una anulada, N, sí se ofrece) y sin una legalización activa. Cambia
 * que solo resta las devoluciones activas (antes también las anuladas) y que no
 * ofrece la que ya se devolvió completa.
 */
final readonly class LegalizacionComisionCatalog
{
    /** Cuántas obligaciones trae la ventana de búsqueda como máximo. */
    public const int SEARCH_LIMIT = 200;

    public const string CONCEPT_TYPE = 'LE';

    private const string TREASURY = '4';

    public function __construct(private mysqli $connection)
    {
    }

    /**
     * Las más nuevas primero, hasta SEARCH_LIMIT.
     *
     * @param  string  $term  el número, o parte del objeto o del beneficiario (documento o nombre)
     * @return list<ObligacionComision>
     */
    public function obligations(string $term = ''): array
    {
        if ($term === '') {
            return $this->find('', []);
        }
        $text = addcslashes($term, '%_\\');

        return $this->find(
            'AND (o.id_orden LIKE ? OR o.conceptorden LIKE ? OR o.tercero LIKE ? OR '.DevolucionComisionCatalog::THIRD_PARTY_NAME.' LIKE ?)',
            ["{$text}%", "%{$text}%", "%{$text}%", "%{$text}%"],
        );
    }

    /**
     * La obligación, si todavía se puede legalizar.
     *
     * @param  int  $except  la legalización que se está cambiando, que no cuenta como otra
     */
    public function obligation(string $number, int $except = 0): ?ObligacionComision
    {
        return $this->find('AND o.id_orden = ?', [$number], $except)[0] ?? null;
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function concepts(): array
    {
        return array_map(
            static fn (array $row): array => ['code' => (string) $row['codigo'], 'name' => (string) $row['nombre']],
            Query::select($this->connection, 'SELECT codigo, nombre FROM conceptoscontables WHERE modulo = ? AND tipo = ? ORDER BY CAST(codigo AS UNSIGNED), codigo', [self::TREASURY, self::CONCEPT_TYPE]),
        );
    }

    /**
     * La cuenta del gasto: la parametrización activa del concepto que ya regía
     * ese día. Se prefiere la del centro de costo de la obligación y la marcada
     * como débito; si solo tiene de otros centros, sirve esa, como antes.
     *
     * Antes se tomaba la primera fila del concepto, aunque estuviera inactiva,
     * empezara después o fuera de otro centro de costo.
     *
     * @return string '' cuando no hay
     */
    public function expenseAccount(string $concept, string $costCenter, string $date): string
    {
        return (string) (Query::select(
            $this->connection,
            "SELECT cuenta FROM conceptoscontables_det
              WHERE modulo = ? AND tipo = ? AND codigo = ? AND estado = 'S' AND cuenta <> '' AND fechainicial <= ?
              ORDER BY cc = ? DESC, debito = 'S' DESC, fechainicial DESC, id_det DESC LIMIT 1",
            [self::TREASURY, self::CONCEPT_TYPE, $concept, $date, $costCenter],
        )[0]['cuenta'] ?? '');
    }

    /**
     * La cuenta por cobrar de la comisión y su centro de costo: la débito de la
     * primera cuenta activa de la obligación y el de su sección presupuestal
     * (vacío si no tiene). Las mismas de la devolución de comisión.
     *
     * @return array{account: string, cost_center: string}
     */
    public function obligationAccount(string $obligation): array
    {
        $row = Query::select($this->connection, "SELECT cuenta_deb, seccion_presupuestal FROM tesoordenpago_cuenta WHERE id_orden = ? AND estado = 'S' ORDER BY id LIMIT 1", [$obligation])[0] ?? [];
        $costCenter = Query::select($this->connection, 'SELECT id_cc FROM centrocostos_seccionpresupuestal WHERE id_sp = ? ORDER BY id LIMIT 1', [(string) ($row['seccion_presupuestal'] ?? '')])[0]['id_cc'] ?? '';

        return ['account' => trim((string) ($row['cuenta_deb'] ?? '')), 'cost_center' => (string) $costCenter];
    }

    /**
     * @return string '' cuando no existe
     */
    public function thirdPartyName(string $document): string
    {
        $row = Query::select($this->connection, 'SELECT '.DevolucionComisionCatalog::THIRD_PARTY_NAME.' AS nombre FROM terceros t WHERE t.cedulanit = ? LIMIT 1', [$document])[0] ?? null;

        return $row === null ? '' : ((string) $row['nombre'] ?: $document);
    }

    /**
     * @param  list<string>  $bindings
     * @return list<ObligacionComision>
     */
    private function find(string $condition, array $bindings, int $except = 0): array
    {
        $rows = Query::select(
            $this->connection,
            'SELECT o.id_orden, o.fecha, o.conceptorden, o.tercero, '.DevolucionComisionCatalog::THIRD_PARTY_NAME." AS nombre,
                    ROUND(o.valorpagar - o.valorretenciones, 2) AS neto,
                    ROUND(COALESCE((SELECT SUM(d.valor_devolucion) FROM teso_devolucion_comision d WHERE d.cod_obligacion = o.id_orden AND d.estado <> 'N'), 0), 2) AS devuelto
               FROM tesoordenpago o
               JOIN terceros t ON t.cedulanit = o.tercero
              WHERE o.tipo_mov = '201' AND o.estado <> 'R'
                AND EXISTS (SELECT 1 FROM tesoordenpago_comision c WHERE c.orden_id = o.id_orden AND c.comision = 'S')
                AND NOT EXISTS (SELECT 1 FROM teso_legalizacion l WHERE l.cod_obligacion = o.id_orden AND l.estado <> 'N' AND l.consecutivo <> ?)
                {$condition}
             HAVING neto > devuelto
              ORDER BY o.id_orden DESC LIMIT ".self::SEARCH_LIMIT,
            [(string) $except, ...$bindings],
        );

        return array_map(ObligacionComision::fromRow(...), $rows);
    }
}
