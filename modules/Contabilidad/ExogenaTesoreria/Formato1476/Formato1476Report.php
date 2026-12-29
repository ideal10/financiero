<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Formato1476;

use App\LegacyNumber;
use Modules\Contabilidad\ExogenaTesoreria\ContribuyenteReader;

/**
 * The property tax format 1476: one row per property of the AMS report
 * (PropertyTax::generateExogenaReport), completed with the owner's third party
 * record. Replaces teso-exogena1476.php and teso-exogena1476excel.php.
 *
 * Kept from the legacy screen: the property's own address column is blank; the
 * autoappraisal and the CHIP number are always 0; the national property number
 * is department + municipality + cadastral code; an economic destination out of
 * A to K is reported as K; the share is 100 divided by the number of owners.
 */
final class Formato1476Report
{
    public const array COLUMNS = [
        'Tipo de Responsable', 'Tipo de Documento', 'Número de Identificación', 'Primer Apellido', 'Segundo Apellido',
        'Primer Nombre', 'Otros nombres', 'Razón Social', 'Dirección de Notificación', 'Departamento de Notificación',
        'Municipio de Notificación', 'Dirección del Predio', 'Departamento del Predio', 'Municipio del Predio',
        'Valor del Avalúo Catastral', 'Valor Autoevalúo Predio', 'Valor Impuesto a Cargo', 'Número Predial Nacional',
        'Número de Cédula Catastral', 'Número de Matrícula Inmobiliaria', 'Número del Chip', 'Ubicación del Predio',
        'Destino economico', 'Número de Propietarios', 'Participación',
    ];

    /** The columns the Excel template does not have: the property's address, department and municipality. */
    private const array NOT_IN_SPREADSHEET = [11, 12, 13];

    /** The tax charge, which the Excel rounds to pesos. */
    private const int CHARGE = 16;

    private const array DESTINATIONS = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K'];

    public function __construct(private readonly ContribuyenteReader $reader)
    {
    }

    /**
     * @param  list<array<string, mixed>>  $report  the AMS rows
     * @return list<list<string>> one cell per COLUMNS, as the legacy screen printed them
     */
    public function rows(array $report): array
    {
        $location = $this->reader->ubicacion();

        return array_map(fn (array $record): array => $this->row($record, $location), array_values($report));
    }

    /**
     * The rows as the Excel writes them.
     *
     * @param  list<list<string>>  $rows
     * @return list<list<string>>
     */
    public static function spreadsheetRows(array $rows): array
    {
        return array_map(static function (array $row): array {
            $row[self::CHARGE] = (string) round((float) $row[self::CHARGE], 0);

            return array_values(array_diff_key($row, array_flip(self::NOT_IN_SPREADSHEET)));
        }, $rows);
    }

    /**
     * @param  array<string, mixed>  $record
     * @param  array{depto: string, mnpio: string}  $location
     * @return list<string>
     */
    private function row(array $record, array $location): array
    {
        $document = (string) $record['owner_identification_number'];
        $owner = $this->reader->tercero($document);
        $appraisal = $record['appraisal_value'];
        $charge = LegacyNumber::of($appraisal) * (LegacyNumber::of($record['rate_per_mille']) / 1000);
        $owners = $record['owner_count'];
        $destination = in_array($record['economic_destination_code'], self::DESTINATIONS, true) ? $record['economic_destination_code'] : 'K';

        return [
            '1',
            $owner['tipodoc'],
            $document,
            $owner['apellido1'],
            $owner['apellido2'],
            $owner['nombre1'],
            $owner['nombre2'],
            $owner['razonsocial'],
            (string) $record['address'],
            $location['depto'],
            $location['mnpio'],
            '',
            $location['depto'],
            $location['mnpio'],
            (string) $appraisal,
            '0',
            (string) $charge,
            $location['depto'].$location['mnpio'].$record['cadastral_code'],
            (string) $record['cadastral_code'],
            (string) $record['registration_number'],
            '0',
            (string) $record['property_type_id'],
            (string) $destination,
            (string) $owners,
            (string) round((float) LegacyNumber::divide(100, $owners), 2),
        ];
    }
}
