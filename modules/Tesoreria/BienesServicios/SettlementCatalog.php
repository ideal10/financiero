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
final class SettlementCatalog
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
     * The active incomes whose code or name has $term, in code order, as the
     * picker listed them: whether each is parametrized and the accounting
     * concept it gives the line.
     *
     * The picker carried its parametrized flag and its accounting concept
     * from one row to the next: an income of another kind, or of kind C with
     * budget accounts but no source, kept the previous row's. That is kept,
     * over the whole list (the picker showed ten rows a page).
     *
     * @return list<array{code: string, name: string, type: string, taxed: string, vat_code: string, accounting_concept: string, parametrized: bool}>
     */
    public function incomes(string $term = ''): array
    {
        $isParametrized = true;
        $concept = '';
        $incomes = [];
        $rows = Query::select(
            $this->connection,
            "SELECT codigo, nombre, tipo, terceros, gravado, concepto_iva FROM tesoingresos_ventas
              WHERE estado = 'S' AND CONCAT_WS(' ', nombre, codigo) LIKE ? ORDER BY codigo",
            ['%'.$term.'%'],
        );
        foreach ($rows as $row) {
            $code = (string) $row['codigo'];
            if ((string) $row['terceros'] === '') {
                if ($row['tipo'] === 'S') {
                    $detail = Query::select(
                        $this->connection,
                        'SELECT cuentapres, concepto FROM tesoingresos_ventas_det
                          WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_ventas_det WHERE codigo = ?)',
                        [$code, $code],
                    )[0] ?? null;
                    $concept = (string) ($detail['concepto'] ?? '');
                    $isParametrized = ! ((string) ($detail['cuentapres'] ?? '') === '' && $this->firstSource($code) === '');
                } elseif ($row['tipo'] === 'C') {
                    $accounts = 0;
                    foreach (Query::select($this->connection, 'SELECT cuentapres, concepto FROM tesoingresos_ventas_det WHERE codigo = ?', [$code]) as $detail) {
                        $concept = (string) $detail['concepto'];
                        if ((string) $detail['cuentapres'] !== '') {
                            $accounts++;
                        }
                    }
                    $source = $this->firstSource($code);
                    if ($accounts > 0 && $source !== '') {
                        $isParametrized = true;
                    } elseif ($accounts === 0 && $source === '') {
                        $isParametrized = false;
                    }
                }
            } else {
                $isParametrized = in_array($row['terceros'], ['N', 'D', 'M'], true);
            }

            $incomes[] = [
                'code' => $code,
                'name' => (string) $row['nombre'],
                'type' => (string) $row['tipo'],
                'taxed' => (string) $row['gravado'],
                'vat_code' => (string) $row['concepto_iva'],
                'accounting_concept' => $concept,
                'parametrized' => $isParametrized,
            ];
        }

        return $incomes;
    }

    /**
     * The active income with this code, as typing it on the screen found it.
     *
     * @return array{code: string, name: string, taxed: string}|null
     */
    public function income(string $code): ?array
    {
        $row = Query::select(
            $this->connection,
            "SELECT codigo, nombre, gravado FROM tesoingresos_ventas WHERE codigo = ? AND estado = 'S' ORDER BY codigo LIMIT 1",
            [$code],
        )[0] ?? null;

        return $row === null ? null : ['code' => (string) $row['codigo'], 'name' => (string) $row['nombre'], 'taxed' => (string) $row['gravado']];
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
                "SELECT TF.fuente, FC.nombre FROM tesoingresos_ventas_fuentes AS TF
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
     * the screen proposes.
     *
     * @return list<array{id: string, code: string, name: string, percentage: string}>
     */
    public function withholdings(): array
    {
        return array_map(
            fn (array $row): array => ['id' => (string) $row['id'], 'code' => (string) $row['codigo'], 'name' => (string) $row['nombre'], 'percentage' => (string) $row['retencion']],
            Query::select($this->connection, "SELECT id, codigo, nombre, retencion FROM tesoretenciones WHERE estado = 'S'"),
        );
    }

    /**
     * The withholdings the screen added on its own: those of the purchase
     * destination (`ccpetdc_retenciones`). The screen never sent the
     * destination, so these are the ones with an empty one, and their value
     * was always 0 because it never had the base or the VAT either.
     *
     * @return list<SettlementWithholding>
     */
    public function defaultWithholdings(): array
    {
        $withholdings = [];
        foreach (Query::select($this->connection, "SELECT idretencion, porcentaje FROM ccpetdc_retenciones WHERE iddestino = ''") as $row) {
            $named = Query::select($this->connection, "SELECT codigo, nombre FROM tesoretenciones WHERE id = ? AND estado = 'S'", [(string) $row['idretencion']])[0] ?? [];
            $withholdings[] = new SettlementWithholding(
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
