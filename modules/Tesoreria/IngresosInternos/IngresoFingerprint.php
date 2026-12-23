<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IngresosInternos;

use Illuminate\Database\Connection;

/**
 * Una huella de la parametrización de cada ingreso: cambia si cambia algo de
 * lo que usa la liquidación (el ingreso, sus líneas, sus fuentes o las cuentas
 * de sus conceptos contables). Con ella el formulario detecta que alguien
 * modificó el código de ingreso mientras estaba abierto. Guardar el ingreso
 * sin cambios vuelve a escribir sus filas, pero deja la misma huella.
 */
final readonly class IngresoFingerprint
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Los ingresos con su `fingerprint`.
     *
     * @param  list<array<string, mixed>>  $incomes  con su `code`
     * @return list<array<string, mixed>>
     */
    public function incomes(array $incomes): array
    {
        $codes = array_column($incomes, 'code');
        if ($codes === []) {
            return [];
        }
        $headers = $this->grouped('tesoingresos', $codes, ['codigo', 'nombre', 'tipo', 'gravado', 'is_tercero', 'is_cuenta'], 'codigo');
        $lines = $this->grouped('tesoingresos_det', $codes, ['codigo', 'concepto', 'porcentaje', 'cuentapres', 'cuenta_clasificadora', 'vigencia', 'fuente', 'seccion'], 'id_det', active: true);
        $sources = $this->grouped('tesoingresos_fuentes', $codes, ['codigo', 'fuente'], 'id', active: true);
        $accounts = $this->accounts($lines);

        foreach ($incomes as &$income) {
            $key = mb_strtolower((string) $income['code']);
            $incomeLines = $lines[$key] ?? [];
            $income['fingerprint'] = md5((string) json_encode([
                $headers[$key] ?? [],
                $incomeLines,
                $sources[$key] ?? [],
                array_map(static fn (array $line): array => $accounts[mb_strtolower($line['concepto'])] ?? [], $incomeLines),
            ], JSON_INVALID_UTF8_SUBSTITUTE));
        }

        return $incomes;
    }

    /**
     * Las cuentas activas de los conceptos de esas líneas (módulo 4, tipo C),
     * como las lee LiquidacionTransferenciaCatalog::conceptAccounts().
     *
     * @param  array<string, list<array<string, string>>>  $lines
     * @return array<string, list<array<string, string>>>
     */
    private function accounts(array $lines): array
    {
        $concepts = array_values(array_unique(array_filter(array_column(array_merge(...array_values($lines)), 'concepto'))));
        if ($concepts === []) {
            return [];
        }

        return self::byCode($this->db->table('conceptoscontables_det')
            ->where('estado', 'S')->where('modulo', '4')->where('tipo', 'C')->whereIn('codigo', $concepts)
            ->orderBy('id_det')->get(['codigo', 'cuenta', 'cc', 'debito', 'credito', 'fechainicial'])->all());
    }

    /**
     * @param  list<string>  $codes
     * @param  list<string>  $columns
     * @return array<string, list<array<string, string>>>
     */
    private function grouped(string $table, array $codes, array $columns, string $order, bool $active = false): array
    {
        $query = $this->db->table($table)->whereIn('codigo', $codes)->orderBy($order);
        if ($active) {
            $query->where('estado', 'S');
        }

        return self::byCode($query->get($columns)->all());
    }

    /**
     * @param  array<object>  $rows
     * @return array<string, list<array<string, string>>>
     */
    private static function byCode(array $rows): array
    {
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[mb_strtolower((string) $row->codigo)][] = array_map(strval(...), (array) $row);
        }

        return $grouped;
    }
}
