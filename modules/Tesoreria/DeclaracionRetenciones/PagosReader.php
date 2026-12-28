<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionRetenciones;

use App\Query;
use Modules\Tesoreria\EgresoNoPresupuestal\RetencionGuardada;
use mysqli;

/**
 * Lo que ya se le pagó a los terceros por retenciones e ingresos: los pagos de
 * recaudo a terceros y los egresos no presupuestales vigentes.
 */
final class PagosReader
{
    private readonly CuentasOrigen $accounts;

    public function __construct(private readonly mysqli $connection, private readonly DeclaracionCatalog $catalog)
    {
        $this->accounts = new CuentasOrigen($connection);
    }

    /**
     * @throws InvalidDeclaracion si los filtros no dejan ningún concepto
     */
    public function read(ConsultaDeclaracion $request): MovimientosDeclarados
    {
        $concepts = $request->select(array_values(array_filter($this->catalog->concepts(), static fn (ConceptoDeclarado $concept): bool => $concept->kind !== ConceptoDeclarado::DISCOUNT)));
        $byMovement = [];
        foreach ($concepts as $concept) {
            $byMovement["{$concept->kind}-{$concept->movement}"] = $concept;
        }

        $movements = [];
        // El egreso no presupuestal guarda la retención por id o por código, según la fecha (RetencionGuardada).
        foreach ([
            [DocumentoOrigen::EgresoNoPresupuestal, "SELECT d.tipo, IF(d.tipo = 'R' AND p.fecha >= ?, (SELECT t.id FROM tesoretenciones t WHERE t.codigo = d.movimiento LIMIT 1), d.movimiento) AS movimiento, '' AS destino, p.id_pago, p.fecha, p.tercero, p.concepto, p.banco, SUM(d.valor) AS valor
                FROM tesopagotercerosvigant p INNER JOIN tesopagotercerosvigant_det d ON d.id_pago = p.id_pago
               WHERE p.estado = 'S' AND p.fecha BETWEEN ? AND ? AND d.valor > 0
               GROUP BY p.id_pago, d.tipo, d.movimiento ORDER BY p.id_pago", [RetencionGuardada::CODES_SINCE]],
            [DocumentoOrigen::PagoTerceros, "SELECT d.tipo, d.movimiento, d.destino, p.id_pago, p.fecha, p.tercero, p.concepto, p.banco, SUM(d.valor) AS valor
                FROM tesopagoterceros p INNER JOIN tesopagoterceros_det d ON d.id_pago = p.id_pago
               WHERE p.estado = 'S' AND p.fecha BETWEEN ? AND ? AND d.valor > 0
               GROUP BY p.id_pago, d.tipo, d.movimiento, d.destino ORDER BY p.id_pago", []],
        ] as [$source, $sql, $bindings]) {
            foreach (Query::select($this->connection, $sql, [...$bindings, $request->from, $request->until]) as $row) {
                $concept = $byMovement["{$row['tipo']}-{$row['movimiento']}"] ?? null;
                $isOtherDestination = $concept !== null && $request->destination !== '' && count($concept->destinations) > 1 && (string) $row['destino'] !== '' && $row['destino'] !== $request->destination;
                if ($concept !== null && ! $isOtherDestination) {
                    $movements[] = new Movimiento($concept, $source, (int) $row['id_pago'], (string) $row['fecha'], (string) $row['tercero'], trim((string) $row['concepto']), 0.0, round((float) $row['valor'], 2), $this->accounts->find((string) $row['banco']));
                }
            }
        }

        return new MovimientosDeclarados($concepts, $movements);
    }
}
