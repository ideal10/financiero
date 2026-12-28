<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CertificadoRetencion;

use App\Query;
use Modules\Tesoreria\Egreso\PagosSql;
use Modules\Tesoreria\ParametrosContables;
use Modules\Tesoreria\Tercero\TerceroRecord;
use mysqli;

/**
 * Lo que se le retuvo a un tercero, como lo sumaba teso-certificados.php:
 *
 * - si la retención se causa en la obligación (`tesoparametros.conta_pago` 1),
 *   por la fecha y el tercero de la obligación, esté pagada o no; si se causa
 *   en el egreso, por los del egreso;
 * - más las retenciones de los egresos no presupuestales, sobre todo su valor.
 *
 * Cambia a propósito (docs/es/tesoreria/certificados-retencion.md): la base es
 * la que guardó cada retención, no la de toda la obligación, y las retenciones
 * en cero no salen.
 */
final class RetencionesReader
{
    /** La base de la retención; si no se guardó, la de la obligación, como antes. Alias: r la línea, t la retención, o la obligación. */
    public const string BASE = "IF(COALESCE(r.base, 0) <> 0, r.base, IF(t.iva = '1', o.iva, o.base))";

    public function __construct(private readonly mysqli $connection)
    {
    }

    public function read(ConsultaRetenciones $request): RetencionesPracticadas
    {
        [$filter, $values] = $request->retention === 0 ? ['', []] : [' AND t.id = ?', [$request->retention]];
        $bindings = [$request->thirdParty, $request->from, $request->until, $request->type->value, ...$values];

        $rows = [
            ...Query::select($this->connection, $this->ordersSql().$filter, $bindings),
            ...Query::select($this->connection, "SELECT 'N' AS origen, p.id_pago AS documento, 0 AS id_orden, p.fecha, p.concepto, t.codigo, t.nombre, p.valor AS base, r.valor
                FROM tesopagotercerosvigant p
                INNER JOIN tesopagotercerosvigant_retenciones r ON r.id_egreso = p.id_pago
                INNER JOIN tesoretenciones t ON t.id = r.id_retencion
                WHERE p.tercero = ? AND p.fecha BETWEEN ? AND ? AND p.estado <> 'N' AND r.valor <> 0 AND t.destino = ?".$filter, $bindings),
        ];
        $documents = array_map(RetencionDocumento::fromRow(...), $rows);
        usort($documents, static fn (RetencionDocumento $a, RetencionDocumento $b): int => [$a->date, $a->source, $a->number, $a->code] <=> [$b->date, $b->source, $b->number, $b->code]);

        return new RetencionesPracticadas($documents);
    }

    /**
     * El tercero como está hoy.
     *
     * @throws InvalidCertificadoRetencion si no existe
     */
    public function thirdParty(string $document): TerceroRecord
    {
        $row = Query::select($this->connection, 'SELECT '.implode(', ', TerceroRecord::COLUMNS).' FROM terceros WHERE cedulanit = ? LIMIT 1', [$document])[0]
            ?? throw new InvalidCertificadoRetencion("El tercero {$document} no existe.");

        return TerceroRecord::fromRow((object) $row);
    }

    /**
     * Las retenciones que se pueden certificar solas: las que tienen tipo.
     *
     * @return list<array{id: int, code: string, name: string, type: string}>
     */
    public function retentions(): array
    {
        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'code' => (string) $row['codigo'],
            'name' => trim((string) $row['nombre']),
            'type' => (string) $row['destino'],
        ], Query::select($this->connection, "SELECT id, codigo, nombre, destino FROM tesoretenciones WHERE destino IN ('N', 'D', 'M') ORDER BY codigo"));
    }

    /** El municipio de la entidad, donde consigna lo que retiene, o ''. */
    public function city(): string
    {
        $row = Query::select($this->connection, "SELECT d.nom_mnpio FROM configbasica c INNER JOIN danemnpio d ON d.danedpto = c.depto AND d.danemnpio = c.mnpio WHERE c.estado = 'S' LIMIT 1")[0] ?? null;

        return trim((string) ($row['nom_mnpio'] ?? ''));
    }

    /**
     * El movimiento 201 es la obligación; el 401, su reversión.
     */
    private function ordersSql(): string
    {
        $lines = "INNER JOIN tesoordenpago_retenciones r ON r.id_orden = o.id_orden
            INNER JOIN tesoretenciones t ON t.id = r.id_retencion";
        $valid = "o.tipo_mov = '201' AND o.estado NOT IN ('R', 'N') AND r.valor <> 0 AND t.destino = ?";
        $base = self::BASE;

        if (ParametrosContables::paysThroughPayables($this->connection)) {
            return "SELECT 'O' AS origen, o.id_orden AS documento, o.id_orden, o.fecha, o.conceptorden AS concepto, t.codigo, t.nombre, {$base} AS base, r.valor
                FROM tesoordenpago o {$lines}
                WHERE o.tercero = ? AND o.fecha BETWEEN ? AND ? AND {$valid}";
        }

        // Una obligación pagada por partes se cuenta una sola vez.
        return "SELECT 'E' AS origen, e.id_egreso AS documento, o.id_orden, e.fecha, e.concepto, t.codigo, t.nombre, {$base} AS base, r.valor
            FROM tesoegresos e INNER JOIN tesoordenpago o ON o.id_orden = e.id_orden {$lines}
            WHERE e.tercero = ? AND e.fecha BETWEEN ? AND ? AND e.tipo_mov = '201' AND e.estado = 'S' AND ".PagosSql::unoPorOrden('e')." AND {$valid}";
    }
}
