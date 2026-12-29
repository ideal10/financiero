<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Formato1481;

use Illuminate\Database\Connection;
use Modules\Contabilidad\ExogenaTesoreria\ContribuyenteReader;

/**
 * The industry and commerce format 1481 of a year: the declarations of the
 * year before that were paid and dated in that year. Replaces
 * teso-exogena1481.php and teso-exogena1481excel.php.
 *
 * Kept from the legacy screen: one row per taxpayer, with the figures of the
 * one declaration and activity the database picks when there are several (the
 * query groups by taxpayer without adding); the tax is reported both as charged
 * and as paid; the phone is the mobile when the taxpayer has an email and the
 * landline otherwise; the Excel reads the names, the address and the email as
 * ISO-8859-1, which garbles the accented letters.
 */
final class Formato1481Report
{
    public const array COLUMNS = [
        'Tipo de Documento', 'Número de Identificación', 'Primer Apellido', 'Segundo Apellido', 'Primer Nombre',
        'Otros nombres', 'Razón Social', 'Dirección', 'Departamento', 'Municipio', 'Actividad Económica Principal',
        'Número Establecimientos', 'Ingresos Brutos Jurisdicción', 'Ingresos Brutos Otras jurisdicciones',
        'Devoluciones Deducciones Exenciones Jurisdicción', 'Ingresos Netos Jurisdicción',
        'Impuesto Industria y Comercio a cargo', 'Impuesto Industria y Comercio pagado', 'Avisos y tableros',
        'Bomberil', 'Telefono', 'correo',
    ];

    public function __construct(private readonly Connection $db, private readonly ContribuyenteReader $reader)
    {
    }

    /**
     * @return list<array<string, string>> what rows() and spreadsheetRows() print
     */
    public function records(int $year): array
    {
        $declarations = $this->db->select(
            "SELECT TB1.tercero, TB2.codigociiu, CAST(TB2.ingreso AS CHAR) AS ingreso, CAST(TB3.industria AS CHAR) AS industria,
                CAST(TB3.avisos AS CHAR) AS avisos, CAST(TB3.bomberil AS CHAR) AS bomberil
            FROM tesoindustria TB1, tesoindustria_ciiu TB2, tesoindustria_det TB3
            WHERE TB1.estado = 'P' AND TB1.ageliquidado = ? AND year(TB1.fecha) = ?
                AND TB1.id_industria = TB2.id_industria AND TB1.id_industria = TB3.id_industria
            GROUP BY TB1.tercero",
            [(string) ($year - 1), (string) $year],
        );
        $location = $this->reader->ubicacion();

        return array_map(function (object $declaration) use ($location): array {
            $taxpayer = $this->reader->tercero((string) $declaration->tercero);

            return array_map(static fn (mixed $value): string => (string) $value, (array) $declaration) + $taxpayer + $location + [
                'contacto' => $taxpayer['email'] !== '' ? $taxpayer['celular'] : $taxpayer['telefono'],
            ];
        }, $declarations);
    }

    /**
     * The screen's rows, one cell per COLUMNS.
     *
     * @param  list<array<string, string>>  $records
     * @return list<list<string>>
     */
    public static function rows(array $records): array
    {
        return array_map(static fn (array $r): array => [
            $r['tipodoc'], $r['tercero'], $r['apellido1'], $r['apellido2'], $r['nombre1'], $r['nombre2'], $r['razonsocial'],
            $r['direccion'], $r['depto'], $r['mnpio'], $r['codigociiu'], '1', $r['ingreso'], '0', '0', $r['ingreso'],
            $r['industria'], $r['industria'], $r['avisos'], $r['bomberil'], $r['contacto'], $r['email'],
        ], $records);
    }

    /**
     * The Excel template has its own columns, from A to X.
     *
     * @param  list<array<string, string>>  $records
     * @return list<list<string>>
     */
    public static function spreadsheetRows(array $records): array
    {
        $legacy = static fn (string $text): string => (string) mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');

        return array_map(static fn (array $r): array => [
            $r['tipodoc'], $r['tercero'], $legacy($r['apellido1']), $legacy($r['apellido2']), $legacy($r['nombre1']),
            $legacy($r['nombre2']), $legacy($r['razonsocial']), $legacy($r['direccion']), $r['depto'], $r['mnpio'],
            $r['contacto'], $legacy($r['email']), $r['codigociiu'], '', '1', $r['ingreso'], '0', $r['ingreso'],
            $r['industria'], $r['industria'], $r['avisos'], $r['avisos'], $r['bomberil'], $r['bomberil'],
        ], $records);
    }
}
