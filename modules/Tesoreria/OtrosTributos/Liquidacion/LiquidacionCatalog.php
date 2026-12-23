<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos\Liquidacion;

use Illuminate\Database\Connection;
use Modules\Tesoreria\IngresosInternos\IngresoFingerprint;
use Modules\Tesoreria\IngresosInternos\RubroLiquidacion;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaCatalog;
use Modules\Tesoreria\OtrosTributos\AccountMark;
use Modules\Tesoreria\OtrosTributos\IngresoParametrizacionCheck;

/**
 * Los ingresos que se pueden liquidar como otros tributos, con su precio, su
 * reparto y el rubro en que los recauda el recibo de caja; y las cuentas con
 * que se contabilizan.
 *
 * Se conserva de OtrosRecaudosModel, cada cosa con su prueba:
 * - un ingreso sirve si tiene precio activo y, en alguna de sus líneas, el
 *   concepto contable; si es propio, también la sección, la cuenta
 *   presupuestal y la fuente;
 * - las cuentas del concepto son las más nuevas, sin importar la fecha
 *   (getConceptoDet() quería filtrar por fecha, pero su comparación siempre
 *   era cierta), y una línea sin sección va al centro de costo 01.
 *
 * Cambia a propósito (docs/es/tesoreria/liquidacion-otros-tributos.md): los
 * ingresos que no sirven también se listan, con lo que les falta, y no sirve
 * uno que el recibo de caja no podría contabilizar completo.
 */
final class LiquidacionCatalog
{
    /** Con qué medio de pago y vigencia del gasto escribe el presupuesto el recibo de caja. */
    private const string PAYMENT = 'CSF';

    private const string EXPENSE_VALIDITY = '1';

    private readonly LiquidacionTransferenciaCatalog $shared;

    private readonly RubroLiquidacion $rubros;

    /** @var array<string, list<array<string, mixed>>> */
    private array $lines = [];

    public function __construct(private readonly Connection $db)
    {
        $this->shared = new LiquidacionTransferenciaCatalog($db);
        $this->rubros = new RubroLiquidacion($db);
    }

    /**
     * Los ingresos activos, primero los de código sin números. `price` es 0 si
     * el valor es libre; `missing` dice por qué no se puede escoger;
     * `fingerprint` cambia si cambia algo de su parametrización o su precio.
     *
     * @return list<array{code: string, name: string, type: string, own: bool, price: float, usable: bool, missing: string, lines: list<array{percentage: string, rubro: string, rubro_name: string, source: string, source_name: string}>, fingerprint: string}>
     */
    public function incomes(): array
    {
        $rows = $this->db->table('tesoingresos')->where('estado', 'S')
            ->orderByRaw("(codigo REGEXP '^[0-9]+\$') ASC, CASE WHEN codigo REGEXP '^[0-9]+\$' THEN CAST(codigo AS UNSIGNED) ELSE 0 END, codigo")
            ->get(['codigo', 'nombre', 'tipo', 'is_tercero'])->all();
        $codes = array_map(static fn (object $row): string => (string) $row->codigo, $rows);
        $prices = $this->prices();
        $diagnoses = IngresoParametrizacionCheck::forConnection($this->db)->diagnose($codes, AccountMark::DebitYes);

        $incomes = [];
        foreach ($rows as $row) {
            $code = (string) $row->codigo;
            $price = $prices[mb_strtolower($code)] ?? null;
            $missing = $this->missing($row, $price, $diagnoses[$code]->errors);
            $incomes[] = [
                'code' => $code,
                'name' => (string) $row->nombre,
                'type' => (string) $row->tipo,
                'own' => (int) $row->is_tercero === 2,
                'price' => (float) $price,
                'usable' => $missing === '',
                'missing' => $missing,
                'lines' => $this->budgetOfIncome($code),
            ];
        }

        return array_map(
            static fn (array $income): array => ['fingerprint' => md5($income['fingerprint'].'|'.$income['price'].'|'.$income['missing'])] + $income,
            (new IngresoFingerprint($this->db))->incomes($incomes),
        );
    }

    /**
     * Un ingreso, activo o no; null si no existe. `missing` es como en incomes().
     *
     * @return array{code: string, name: string, price: float, missing: string}|null
     */
    public function income(string $code): ?array
    {
        $row = $this->db->table('tesoingresos')->where('codigo', $code)->first(['codigo', 'nombre', 'estado', 'is_tercero']);
        if ($row === null) {
            return null;
        }
        $code = (string) $row->codigo;
        $price = $this->prices($code)[mb_strtolower($code)] ?? null;
        $errors = $row->estado === 'S'
            ? IngresoParametrizacionCheck::forConnection($this->db)->diagnose([$code], AccountMark::DebitYes)[$code]->errors
            : ['No está activo.'];

        return ['code' => $code, 'name' => (string) $row->nombre, 'price' => (float) $price, 'missing' => $this->missing($row, $price, $errors)];
    }

    /**
     * Las líneas activas de la última vigencia del ingreso.
     *
     * @return list<array<string, mixed>>
     */
    public function incomeLines(string $code): array
    {
        return $this->lines[mb_strtolower($code)] ??= $this->shared->incomeLines($code);
    }

    public function costCenterOf(string $section): string
    {
        return $section === '' ? LiquidacionTransferenciaCatalog::DEFAULT_COST_CENTER : $this->shared->costCenterOf($section);
    }

    /**
     * La cuenta débito y la crédito de un concepto; vacía la que no tiene.
     *
     * @return array{debit: string, credit: string}
     */
    public function conceptAccounts(string $concept, string $costCenter): array
    {
        $accounts = ['debit' => '', 'credit' => ''];
        foreach ($this->shared->conceptAccounts($concept, $costCenter) as $row) {
            $side = $row['debito'] === 'S' ? 'debit' : 'credit';
            $accounts[$side] = $accounts[$side] === '' ? (string) $row['cuenta'] : $accounts[$side];
        }

        return $accounts;
    }

    /**
     * Cómo afectará el presupuesto el recibo de caja que cobre estos ingresos
     * (ContabilizacionOtrosRecaudos): por cada línea con cuenta, su porcentaje
     * del valor, en la fuente de la línea o la del ingreso.
     *
     * @param  list<LiquidacionLine>  $lines
     * @return list<array{income: string, income_name: string, rubro: string, rubro_name: string, source: string, source_name: string, value: float}>
     */
    public function budget(array $lines): array
    {
        $budget = [];
        foreach ($lines as $line) {
            $rows = $this->budgetRows($line->income, (float) $line->value);
            foreach ($rows === [] ? [] : $this->rubros->budget($rows) as $row) {
                $budget[] = ['income' => $line->income, 'income_name' => $line->incomeName] + $row;
            }
        }

        return $budget;
    }

    /**
     * @return list<array{percentage: string, rubro: string, rubro_name: string, source: string, source_name: string}>
     */
    private function budgetOfIncome(string $code): array
    {
        $rows = $this->budgetRows($code, 0.0);
        $budget = $rows === [] ? [] : $this->rubros->budget($rows);

        return array_map(static fn (array $row, array $rubro): array => [
            'percentage' => $row['percentage'],
            'rubro' => $rubro['rubro'],
            'rubro_name' => $rubro['rubro_name'],
            'source' => $rubro['source'],
            'source_name' => $rubro['source_name'],
        ], $rows, $budget);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function budgetRows(string $code, float $value): array
    {
        $rows = [];
        foreach ($this->incomeLines($code) as $line) {
            if (trim((string) $line['cuentapres']) === '') {
                continue;
            }
            $source = (string) $line['fuente'];
            $rows[] = [
                'account' => (string) $line['cuentapres'],
                'source' => $source !== '' ? $source : (string) $this->db->table('tesoingresos_fuentes')->where('codigo', $code)->where('estado', 'S')->orderBy('id')->value('fuente'),
                'section' => (string) $line['seccion'],
                'medium' => self::PAYMENT,
                'expenseValidity' => self::EXPENSE_VALIDITY,
                'value' => $value * ((float) $line['porcentaje'] / 100),
                'percentage' => (string) $line['porcentaje'],
            ];
        }

        return $rows;
    }

    /**
     * El precio activo de cada ingreso, por código en minúsculas. Si hay
     * varios, el primero, como lo toma la parametrización del ingreso.
     *
     * @return array<string, float>
     */
    private function prices(?string $code = null): array
    {
        $prices = [];
        $rows = $this->db->table('tesoingresos_precios')->where('estado', 'S')->orderBy('precio')->orderBy('fecha');
        foreach (($code === null ? $rows : $rows->where('ingreso', $code))->get(['ingreso', 'precio']) as $row) {
            $prices[mb_strtolower((string) $row->ingreso)] ??= (float) $row->precio;
        }

        return $prices;
    }

    /**
     * @param  list<string>  $errors  los del diagnóstico de la parametrización
     */
    private function missing(object $income, ?float $price, array $errors): string
    {
        if ($errors !== []) {
            return implode(' ', $errors);
        }
        if ($price === null) {
            return 'No tiene un precio activo.';
        }
        if (! in_array((int) $income->is_tercero, [1, 2], true)) {
            return 'Falta definir si es propio o para terceros.';
        }
        if ((int) $income->is_tercero === 1) {
            return '';
        }
        $complete = array_filter(
            $this->incomeLines((string) $income->codigo),
            static fn (array $line): bool => (string) $line['seccion'] !== '' && (string) $line['cuentapres'] !== '' && (string) $line['fuente'] !== '',
        );

        return $complete === [] ? 'Es un ingreso propio y le falta la sección, la cuenta presupuestal o la fuente.' : '';
    }
}
