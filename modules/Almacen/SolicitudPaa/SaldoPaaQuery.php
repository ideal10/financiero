<?php

declare(strict_types=1);

namespace Modules\Almacen\SolicitudPaa;

use App\Query;
use Modules\Almacen\Adquisiciones\Paa;
use mysqli;

/**
 * Reads what an entry of the plan has taken. A recorder calls it after
 * locking the entry, so what it reads cannot change before it saves.
 */
final readonly class SaldoPaaQuery
{
    private const string ANNULLED = 'N';

    public function __construct(private mysqli $connection)
    {
    }

    /**
     * @param  int  $exceptRequest  the request being edited or approved, which does not hold value against itself
     */
    public function of(Paa $entry, int $exceptRequest = 0): SaldoPaa
    {
        $certified = Query::select(
            $this->connection,
            'SELECT SUM(valor_solicitado) AS total FROM inve_certificado_paa WHERE codigo_paa = ? AND vigencia = ? AND estado <> ?',
            [$entry->number, $entry->fiscalYear, self::ANNULLED],
        )[0]['total'] ?? 0;
        $pending = Query::select(
            $this->connection,
            'SELECT SUM(valor) AS total FROM inve_solicitud_paa WHERE paa_id = ? AND tipo = ? AND estado = ? AND id <> ?',
            [$entry->id, TipoSolicitudPaa::Certificate->value, EstadoSolicitudPaa::Pending->value, $exceptRequest],
        )[0]['total'] ?? 0;

        return new SaldoPaa($entry->currentYear, round((float) $certified, 2), round((float) $pending, 2));
    }

    /**
     * The UNSPSC codes its certificates and pending certificate requests
     * have, which a modification cannot take out.
     *
     * @return list<string>
     */
    public function codesInUse(Paa $entry): array
    {
        $rows = Query::select(
            $this->connection,
            'SELECT d.codigo_aprobado AS codigo FROM inve_certificado_paa_det d INNER JOIN inve_certificado_paa c ON c.id = d.certificado_id
                WHERE c.codigo_paa = ? AND c.vigencia = ? AND c.estado <> ?
             UNION
             SELECT d.codigo FROM inve_solicitud_paa_codigo d INNER JOIN inve_solicitud_paa s ON s.id = d.solicitud_id
                WHERE s.paa_id = ? AND s.tipo = ? AND s.estado = ?',
            [$entry->number, $entry->fiscalYear, self::ANNULLED, $entry->id, TipoSolicitudPaa::Certificate->value, EstadoSolicitudPaa::Pending->value],
        );

        return array_map(static fn (array $row): string => (string) $row['codigo'], $rows);
    }
}
