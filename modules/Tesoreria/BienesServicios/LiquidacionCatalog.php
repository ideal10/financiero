<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use App\Query;
use mysqli;

/**
 * What the Liquidar Bienes y Servicios screen looks up: the next number, the
 * goods and services incomes (`tesoingresos_ventas`) and their sources, the
 * VAT concepts and the withholdings, with the rules of the legacy screen and
 * its pickers (bienesservicios-ventana01.php, bienesserviciosfuentes-ventana.php).
 */
final class LiquidacionCatalog
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The number the next settlement takes, as selconsecutivo() gave it.
     */
    public function nextNumber(): int
    {
        $rows = Query::select($this->connection, 'SELECT MAX(CONVERT(id_recaudo, SIGNED INTEGER)) AS number FROM tesobienesservicios');

        return (int) ($rows[0]['number'] ?? 0) + 1;
    }

    /**
     * Los ingresos activos cuyo código o nombre tiene $term, por código.
     *
     * El selector legacy pasaba de una fila a la siguiente si estaba
     * parametrizado y su concepto contable, así que un ingreso podía salir
     * con los de otro: aquí cada uno lleva solo lo suyo.
     *
     * @return list<IngresoLiquidable>
     */
    public function incomes(string $term = ''): array
    {
        return $this->saleIncomes("CONCAT_WS(' ', nombre, codigo) LIKE ?", '%'.$term.'%');
    }

    /**
     * El ingreso activo con este código, o null.
     */
    public function saleIncome(string $code): ?IngresoLiquidable
    {
        return $this->saleIncomes('codigo = ?', $code)[0] ?? null;
    }

    /**
     * El concepto contable es el del primer detalle de la última vigencia
     * en uno simple y el del último detalle en los demás, como en la legacy.
     * Está parametrizado: uno de terceros, si dice de quién; uno compuesto,
     * con cuenta presupuestal y fuente; los demás, con alguna de las dos.
     *
     * @return list<IngresoLiquidable>
     */
    private function saleIncomes(string $where, string $binding): array
    {
        $incomes = [];
        $rows = Query::select(
            $this->connection,
            "SELECT codigo, nombre, tipo, terceros, gravado, concepto_iva FROM tesoingresos_ventas WHERE estado = 'S' AND {$where} ORDER BY codigo",
            [$binding],
        );
        foreach ($rows as $row) {
            $code = (string) $row['codigo'];
            $details = $row['tipo'] === 'S'
                ? array_slice(Query::select(
                    $this->connection,
                    'SELECT cuentapres, concepto FROM tesoingresos_ventas_det
                      WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_ventas_det WHERE codigo = ?)',
                    [$code, $code],
                ), 0, 1)
                : Query::select($this->connection, 'SELECT cuentapres, concepto FROM tesoingresos_ventas_det WHERE codigo = ?', [$code]);
            $hasAccount = array_filter(array_column($details, 'cuentapres'), static fn (mixed $account): bool => (string) $account !== '') !== [];
            $hasSource = $this->firstSource($code) !== '';
            $thirdParties = (string) $row['terceros'];

            $incomes[] = new IngresoLiquidable(
                $code,
                (string) $row['nombre'],
                (string) $row['tipo'],
                $row['gravado'] === 'S',
                (string) $row['concepto_iva'],
                $details === [] ? '' : (string) $details[array_key_last($details)]['concepto'],
                match (true) {
                    $thirdParties !== '' => in_array($thirdParties, ['N', 'D', 'M'], true),
                    $row['tipo'] === 'C' => $hasAccount && $hasSource,
                    default => $hasAccount || $hasSource,
                },
            );
        }

        return $incomes;
    }

    /**
     * The active sources of an income whose code or name has $term.
     *
     * @return list<array{code: string, name: string}>
     */
    public function sources(string $incomeCode, string $term = ''): array
    {
        return array_map(
            fn (array $row): array => ['code' => (string) $row['fuente'], 'name' => (string) $row['nombre']],
            Query::select(
                $this->connection,
                "SELECT DISTINCT TF.fuente, FC.nombre FROM tesoingresos_ventas_fuentes AS TF
                  INNER JOIN ccpet_fuentes_cuipo AS FC ON TF.fuente = FC.codigo_fuente
                  WHERE TF.codigo = ? AND TF.estado = 'S' AND CONCAT_WS(' ', TF.fuente, FC.nombre) LIKE ?",
                [$incomeCode, '%'.$term.'%'],
            ),
        );
    }

    /**
     * The rate and name of a VAT concept (`conceptoscontables`, module 4,
     * type IG), or null when there is none.
     *
     * @return array{percentage: string, name: string}|null
     */
    public function vatConcept(string $code): ?array
    {
        $row = Query::select(
            $this->connection,
            "SELECT porcentaje, nombre FROM conceptoscontables WHERE modulo = '4' AND tipo = 'IG' AND codigo = ? LIMIT 1",
            [$code],
        )[0] ?? null;

        return $row === null ? null : ['percentage' => (string) $row['porcentaje'], 'name' => (string) $row['nombre']];
    }

    /**
     * The active withholdings for the Retenciones tab, with the percentage
     * the screen proposes and whether it is taken from the VAT.
     *
     * @return list<array{id: string, code: string, name: string, percentage: string, on_vat: bool}>
     */
    public function withholdings(): array
    {
        return array_map(
            fn (array $row): array => ['id' => (string) $row['id'], 'code' => (string) $row['codigo'], 'name' => (string) $row['nombre'], 'percentage' => (string) $row['retencion'], 'on_vat' => (string) $row['iva'] === '1'],
            Query::select($this->connection, "SELECT id, codigo, nombre, retencion, iva FROM tesoretenciones WHERE estado = 'S'"),
        );
    }

    /**
     * The withholdings the screen added on its own: those of the purchase
     * destination (`ccpetdc_retenciones`). The screen never sent the
     * destination, so these are the ones with an empty one, and their value
     * was always 0 because it never had the base or the VAT either.
     *
     * @return list<RetencionLiquidacion>
     */
    public function defaultWithholdings(): array
    {
        $withholdings = [];
        foreach (Query::select($this->connection, "SELECT idretencion, porcentaje FROM ccpetdc_retenciones WHERE iddestino = ''") as $row) {
            $named = Query::select($this->connection, "SELECT codigo, nombre FROM tesoretenciones WHERE id = ? AND estado = 'S'", [(string) $row['idretencion']])[0] ?? [];
            $withholdings[] = new RetencionLiquidacion(
                (string) $row['idretencion'],
                ($named['codigo'] ?? '').' - '.($named['nombre'] ?? ''),
                (string) $row['porcentaje'],
                0.0,
            );
        }

        return $withholdings;
    }

    private function firstSource(string $incomeCode): string
    {
        $rows = Query::select($this->connection, "SELECT fuente FROM tesoingresos_ventas_fuentes WHERE codigo = ? AND estado = 'S'", [$incomeCode]);

        return (string) ($rows[0]['fuente'] ?? '');
    }
}
