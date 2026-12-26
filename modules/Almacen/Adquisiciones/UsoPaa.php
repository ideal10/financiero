<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use App\Query;
use mysqli;

/**
 * What uses a plan entry: its certificates, which name it by number and
 * year, and the requests still open (pending or returned) to certify or
 * modify it. Annulled ones do not count. An entry in use is neither edited
 * nor annulled; it changes through a modification request.
 *
 * The CDP requests made with the entry do not count on purpose.
 */
final readonly class UsoPaa
{
    private const string ANNULLED = 'N';

    public function __construct(private mysqli $connection)
    {
    }

    /**
     * @return array{certificates: list<array{id: int, number: string, date: string, value: float}>, requests: list<array{id: int, number: string}>}
     */
    public function of(Paa $entry): array
    {
        return [
            'certificates' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'number' => (string) $row['codigo'],
                'date' => (string) $row['fecha'],
                'value' => (float) $row['valor_solicitado'],
            ], Query::select(
                $this->connection,
                'SELECT id, codigo, fecha, valor_solicitado FROM inve_certificado_paa WHERE codigo_paa = ? AND vigencia = ? AND estado <> ? ORDER BY codigo',
                [$entry->number, $entry->fiscalYear, self::ANNULLED],
            )),
            'requests' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'number' => (string) $row['consecutivo'],
            ], Query::select(
                $this->connection,
                "SELECT id, consecutivo FROM inve_solicitud_paa WHERE paa_id = ? AND estado IN ('P', 'D') ORDER BY consecutivo",
                [$entry->id],
            )),
        ];
    }

    /**
     * "1 certificado", "2 certificados y 1 solicitud en trámite", or '' when
     * nothing uses it.
     *
     * @param  array{certificates: list<mixed>, requests: list<mixed>}  $usage
     */
    public static function summary(array $usage): string
    {
        $certificates = count($usage['certificates']);
        $requests = count($usage['requests']);

        return implode(' y ', array_filter([
            $certificates === 0 ? '' : $certificates.($certificates === 1 ? ' certificado' : ' certificados'),
            $requests === 0 ? '' : $requests.($requests === 1 ? ' solicitud en trámite' : ' solicitudes en trámite'),
        ]));
    }
}
