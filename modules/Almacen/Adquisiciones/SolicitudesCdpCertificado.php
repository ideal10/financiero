<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use App\Query;
use mysqli;

/**
 * Las solicitudes de CDP sin anular que se soportan con un certificado del PAA.
 * Mientras las tenga no se anula ni toma una fecha posterior a la de ellas.
 */
final readonly class SolicitudesCdpCertificado
{
    public function __construct(private mysqli $connection)
    {
    }

    /**
     * @return list<array{number: int, year: string, date: string}>  la fecha en Y-m-d
     */
    public function of(int $certificate): array
    {
        return array_map(static fn (array $row): array => [
            'number' => (int) $row['consecutivo'],
            'year' => (string) $row['vigencia'],
            'date' => (string) $row['fecha_solicitud'],
        ], Query::select(
            $this->connection,
            "SELECT consecutivo, vigencia, fecha_solicitud FROM plan_solicitud_cdp WHERE certificado_paa_id = ? AND estado <> 'N' ORDER BY id",
            [$certificate],
        ));
    }

    /**
     * @throws InvalidPaa
     */
    public function assertNone(int $certificate, string $number): void
    {
        $requests = $this->of($certificate);
        if ($requests !== []) {
            throw new InvalidPaa("El certificado {$number} no se puede anular: lo usa la solicitud de CDP ".implode(', ', array_column($requests, 'number')).'. Anúlela primero.');
        }
    }

    /**
     * @param  string  $date  Y-m-d, la que tomaría el certificado
     *
     * @throws InvalidPaa
     */
    public function assertDate(int $certificate, string $date): void
    {
        foreach ($this->of($certificate) as $request) {
            if ($date > $request['date']) {
                throw new InvalidPaa("La fecha del certificado no puede ser posterior a la de la solicitud de CDP {$request['number']} (".implode('/', array_reverse(explode('-', $request['date']))).').');
            }
        }
    }
}
