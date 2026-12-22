<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use App\Query;
use mysqli;

/**
 * What uses a plan entry: its certificates, which name it by number and
 * year. Annulled ones do not count. An entry in use is neither edited nor
 * annulled.
 *
 * The CDP requests made with the entry do not count on purpose: that check
 * is expected to move to the approval of the certificate.
 */
final readonly class UsoPaa
{
    private const string ANNULLED = 'N';

    public function __construct(private mysqli $connection)
    {
    }

    /**
     * @return array{certificates: list<array{id: int, number: string, date: string, value: float}>}
     */
    public function of(string $number, string $fiscalYear): array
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
                [$number, $fiscalYear, self::ANNULLED],
            )),
        ];
    }

    /**
     * "1 certificado", "2 certificados", or '' when nothing uses it.
     *
     * @param  array{certificates: list<mixed>}  $usage
     */
    public static function summary(array $usage): string
    {
        $certificates = count($usage['certificates']);

        return $certificates === 0 ? '' : $certificates.($certificates === 1 ? ' certificado' : ' certificados');
    }
}
