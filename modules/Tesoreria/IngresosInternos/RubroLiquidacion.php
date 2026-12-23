<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IngresosInternos;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\LineaModificacion;

/**
 * El rubro presupuestal en que se va a recaudar cada ingreso de una
 * liquidación. La liquidación no escribe en el presupuesto: lo hace su recaudo
 * (AfectacionRecaudo, `pptosinrecibocajappto`) con la cuenta de
 * la parametrización del ingreso, la fuente y la sección de la línea, el medio
 * de pago y la vigencia del gasto 1.
 *
 * El código y el nombre los arma CatalogoRubros, con las partes que la entidad
 * escogió en Parametrización > Presupuesto > Parámetros. La sección y el medio
 * de pago se escogen en el formulario: el código los lleva como SECTION y
 * PAYMENT, y la pantalla los cambia por lo elegido.
 */
final class RubroLiquidacion
{
    /** Donde va la sección presupuestal en el código, si el rubro la lleva. */
    public const string SECTION = '{seccion}';

    /** Donde va el medio de pago en el código, si el rubro lo lleva. */
    public const string PAYMENT = '{medio}';

    /** La vigencia del gasto con que el recaudo escribe el presupuesto. */
    private const string EXPENSE_VALIDITY = '1';

    private readonly CatalogoRubros $rubros;

    public function __construct(private readonly Connection $db, private readonly OrigenIngreso $origin = OrigenIngreso::Internos)
    {
        $this->rubros = new CatalogoRubros($db);
    }

    /**
     * Los ingresos de LiquidacionTransferenciaCatalog::incomes(), cada fuente
     * con su rubro (vacío si no afecta el presupuesto).
     *
     * @param  list<array<string, mixed>>  $incomes
     * @return list<array<string, mixed>>
     */
    public function incomes(array $incomes): array
    {
        $budgetLines = $this->budgetLines(array_column($incomes, 'code'));
        foreach ($incomes as &$income) {
            $lines = $budgetLines[mb_strtolower((string) $income['code'])] ?? [];
            foreach ($income['sources'] as $i => &$source) {
                // Las fuentes de un compuesto son sus líneas, en el mismo orden; las de un simple comparten su única línea.
                $line = $lines[$income['type'] === 'S' ? 0 : $i] ?? null;
                $source += $this->rubro($line['account'] ?? '', $source['code'], $source['section']);
            }
            unset($source);
        }

        return $incomes;
    }

    /**
     * La liquidación para la pantalla, cada línea con el rubro de la
     * parametrización actual de su ingreso. Si ya se cobró, con la sección en
     * que la recaudó: las liquidaciones viejas guardaban el centro de costo en
     * lugar de la sección.
     *
     * @return array<string, mixed>
     */
    public function document(Liquidacion $settlement): array
    {
        $document = $settlement->toArray();
        $budgetLines = $this->budgetLines(array_column($document['lines'], 'income'));
        $sections = $this->collectedSections((int) $settlement->collection);
        foreach ($document['lines'] as &$line) {
            $account = AfectacionRecaudo::lineOf($budgetLines[mb_strtolower($line['income'])] ?? [], $line['section'], $line['source'])['account'] ?? '';
            $collected = $sections[$account.'|'.$line['source']] ?? '';
            $line += $this->rubro($account, $line['source'], $collected === '' ? $line['section'] : $collected);
            if ($collected !== '') {
                $line['rubro'] = str_replace(self::SECTION, $collected, $line['rubro']);
            }
        }

        return $document;
    }

    /**
     * Las filas del presupuesto de un recaudo, guardado o por guardar, con su
     * rubro.
     *
     * @param  list<array<string, mixed>>  $rows  ver Recaudo::$budget y AfectacionRecaudo::rows()
     * @return list<array{rubro: string, rubro_name: string, source: string, source_name: string, value: float}>
     */
    public function budget(array $rows): array
    {
        return array_map(function (array $row): array {
            $line = self::line((string) $row['account'], (string) $row['source'], (string) $row['section'], (string) $row['medium'], (string) $row['expenseValidity']);

            return [
                'rubro' => $this->rubros->codigoCuenta($line),
                'rubro_name' => trim($this->rubros->describir($line)->nombre('nombre_rubro')),
                'source' => (string) $row['source'],
                'source_name' => $this->rubros->nombreFuente((string) $row['source']),
                'value' => (float) $row['value'],
            ];
        }, $rows);
    }

    /**
     * La sección con que el recaudo escribió cada cuenta y fuente en el
     * presupuesto, por "cuenta|fuente".
     *
     * @return array<string, string>
     */
    private function collectedSections(int $collection): array
    {
        $sections = [];
        if ($collection > 0) {
            foreach ($this->db->table($this->origin->budgetTable())->where('idrecibo', $collection)->orderBy('id')->get(['cuenta', 'fuente', 'seccion_presupuestal']) as $row) {
                $sections[$row->cuenta.'|'.$row->fuente] ??= (string) $row->seccion_presupuestal;
            }
        }

        return $sections;
    }

    /**
     * @return array{rubro: string, rubro_name: string}
     */
    private function rubro(string $account, string $source, string $section): array
    {
        if ($account === '') {
            return ['rubro' => '', 'rubro_name' => ''];
        }

        return [
            'rubro' => $this->rubros->codigoCuenta(self::line($account, $source, self::SECTION, self::PAYMENT)),
            // El nombre de una cuenta con auxiliar depende de la sección.
            'rubro_name' => trim($this->rubros->describir(self::line($account, $source, $section, ''))->nombre('nombre_rubro')),
        ];
    }

    private static function line(string $account, string $source, string $section, string $payment, string $expenseValidity = self::EXPENSE_VALIDITY): LineaModificacion
    {
        return new LineaModificacion('', LineaModificacion::INGRESO, '', $section, $expenseValidity, $payment, $account, $source, '', '', '', 0.0);
    }

    /**
     * Las líneas activas de la última vigencia de cada ingreso, por código en
     * minúsculas (la columna no distingue mayúsculas).
     *
     * @param  list<string>  $codes
     * @return array<string, list<array{account: string, fuente: string, seccion: string}>>
     */
    private function budgetLines(array $codes): array
    {
        if ($codes === []) {
            return [];
        }
        $rows = $this->db->table('tesoingresos_det')->whereIn('codigo', array_values(array_unique($codes)))->where('estado', 'S')
            ->orderBy('id_det')->get(['codigo', 'cuentapres', 'fuente', 'seccion', 'vigencia']);
        $latest = [];
        foreach ($rows as $row) {
            $key = mb_strtolower((string) $row->codigo);
            $latest[$key] = max($latest[$key] ?? '', (string) $row->vigencia);
        }
        $lines = [];
        foreach ($rows as $row) {
            $key = mb_strtolower((string) $row->codigo);
            if ((string) $row->vigencia === $latest[$key]) {
                $lines[$key][] = ['account' => trim((string) $row->cuentapres), 'fuente' => (string) $row->fuente, 'seccion' => (string) $row->seccion];
            }
        }

        return $lines;
    }
}
