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
 * The income is the sum of the declaration's activities and the main activity
 * the one with the most income; the legacy query took any one of them.
 *
 * Kept from the legacy screen: one row per taxpayer, with the first declaration
 * when there are several; the tax is reported both as charged and as paid; the
 * phone is the mobile when the taxpayer has an email and the landline otherwise.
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
            "SELECT TB1.tercero,
                (SELECT A.codigociiu FROM tesoindustria_ciiu A WHERE A.id_industria = TB1.id_industria ORDER BY A.ingreso DESC, A.codigociiu LIMIT 1) AS codigociiu,
                CAST(TB2.ingreso AS CHAR) AS ingreso, CAST(TB3.industria AS CHAR) AS industria,
                CAST(TB3.avisos AS CHAR) AS avisos, CAST(TB3.bomberil AS CHAR) AS bomberil
            FROM tesoindustria TB1
            INNER JOIN (SELECT id_industria, SUM(ingreso) AS ingreso FROM tesoindustria_ciiu GROUP BY id_industria) TB2 ON TB2.id_industria = TB1.id_industria
            INNER JOIN tesoindustria_det TB3 ON TB3.id_industria = TB1.id_industria
            WHERE TB1.estado = 'P' AND TB1.ageliquidado = ? AND year(TB1.fecha) = ?
            ORDER BY TB1.tercero, TB1.id_industria",
            [(string) ($year - 1), (string) $year],
        );
        $first = [];
        foreach ($declarations as $declaration) {
            $first[rtrim((string) $declaration->tercero)] ??= $declaration;
        }
        $location = $this->reader->ubicacion();

        return array_map(function (object $declaration) use ($location): array {
            $taxpayer = $this->reader->tercero((string) $declaration->tercero);

            return array_map(static fn (mixed $value): string => (string) $value, (array) $declaration) + $taxpayer + $location + [
                'contacto' => $taxpayer['email'] !== '' ? $taxpayer['celular'] : $taxpayer['telefono'],
            ];
        }, array_values($first));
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
        return array_map(static fn (array $r): array => [
            $r['tipodoc'], $r['tercero'], $r['apellido1'], $r['apellido2'], $r['nombre1'],
            $r['nombre2'], $r['razonsocial'], $r['direccion'], $r['depto'], $r['mnpio'],
            $r['contacto'], $r['email'], $r['codigociiu'], '', '1', $r['ingreso'], '0', $r['ingreso'],
            $r['industria'], $r['industria'], $r['avisos'], $r['avisos'], $r['bomberil'], $r['bomberil'],
        ], $records);
    }
}
