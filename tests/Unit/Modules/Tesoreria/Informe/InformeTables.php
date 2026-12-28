<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Informe;

use Modules\Tesoreria\Informe\ConsultaInforme;
use Modules\Tesoreria\Informe\InformeTesoreria;
use Modules\Tesoreria\Informe\ResultadoInforme;
use Modules\Tesoreria\Informe\TablaInforme;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base temporal con los terceros, las cuentas bancarias y las tablas que pida
 * cada prueba. Las cuentas: 111005 (123-45) y 111006 (678), del banco 800, y
 * 111007, sin número, inactiva.
 */
trait InformeTables
{
    use ThrowawayDatabase;

    /**
     * @param  array<string, array{string, list<string>}>  $tables  tabla => [sus columnas, sus filas]
     */
    private function informeDatabase(array $tables): mysqli
    {
        $con = $this->throwawayDatabase();
        // Producción no usa el modo estricto.
        $con->query("SET SESSION sql_mode=''");
        foreach ([
            'terceros' => ["cedulanit VARCHAR(30) PRIMARY KEY, razonsocial VARCHAR(200) NOT NULL DEFAULT '', persona INT NOT NULL DEFAULT 1, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT ''",
                ["'800', 'BANCO UNO', 1, '', '', '', ''", "'900', 'PROVEEDOR SAS', 1, '', '', '', ''", "'51', '', 2, 'ANA', '', 'RUIZ', ''"]],
            'tesobancosctas' => ['cuenta VARCHAR(20), tercero VARCHAR(30), ncuentaban VARCHAR(50), tipo VARCHAR(20), estado VARCHAR(1)',
                ["'111005', '800', '123-45', 'Corriente', 'S'", "'111006', '800', '678', 'Ahorros', 'S'", "'111007', '', '', 'Ahorros', 'N'"]],
            ...$tables,
        ] as $table => [$columns, $rows]) {
            $con->query("CREATE TABLE {$table} ({$columns})");
            if ($rows !== []) {
                $con->query("INSERT INTO {$table} VALUES (".implode('), (', $rows).')');
            }
        }

        return $con;
    }

    /**
     * Las tablas de un informe de 2026, por su clave.
     *
     * @param  array<string, string>  $filters
     * @return array<string, TablaInforme>
     */
    private function report(InformeTesoreria $report, array $filters = []): array
    {
        $request = ConsultaInforme::fromInput($report, $filters + ['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-12-31']);

        return array_column(ResultadoInforme::read($this->throwawayConnection(), $this->con, $report, $request)->tables, null, 'key');
    }

    /**
     * Esas columnas de cada fila.
     *
     * @return list<list<string|int|float>>
     */
    private static function cells(TablaInforme $table, int ...$columns): array
    {
        return array_map(static fn (array $row): array => array_map(static fn (int $i): string|int|float => $row['cells'][$i], $columns), $table->groups[0]['rows']);
    }

    /**
     * @return list<string>
     */
    private static function paths(TablaInforme $table): array
    {
        return array_column($table->groups[0]['rows'], 'path');
    }
}
