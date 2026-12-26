<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use Modules\Contabilidad\LegacyNames;
use App\Query;
use Modules\Tesoreria\CambioBanco\TipoRecibo;
use Modules\Tesoreria\BienesServicios\IngresoCatalog;
use Modules\Tesoreria\Parametros\Caja;
use Modules\Tesoreria\Parametros\CajaRepository;
use mysqli;

/**
 * What the Recibo de Caja screen (teso-recibocaja.php) looks up: the next
 * number, the treasury parameters, the charge per receipt, the bank accounts
 * of its picker, the cash boxes and the settlement a receipt collects, with
 * its lines.
 *
 * The settlement is read as typing its number filled the screen, quirks
 * included: the property tax lines take the current or previous year income
 * by the year on the screen (Vigencia), not by the receipt's date; the
 * industry and commerce line is the tax divided by its installments; and
 * every receipt starts with the charge per receipt when the year has one.
 */
final class ReciboCajaCatalog
{
    private readonly LegacyNames $names;

    public function __construct(private readonly mysqli $connection)
    {
        $this->names = new LegacyNames($connection);
    }

    /**
     * The number the next receipt takes, as selconsecutivo() gave it.
     */
    public function nextNumber(): int
    {
        return (int) (Query::select($this->connection, 'SELECT MAX(CONVERT(id_recibos, SIGNED INTEGER)) AS maximo FROM tesoreciboscaja')[0]['maximo'] ?? 0) + 1;
    }

    /**
     * Whether a receipt already has this number, as the screen checked the
     * number it showed before saving.
     */
    public function exists(string $number): bool
    {
        return Query::select($this->connection, 'SELECT id_recibos FROM tesoreciboscaja WHERE id_recibos = ? LIMIT 1', [$number]) !== [];
    }

    /**
     * The accounting account of the bank account with this number, as the
     * goods and services receipt resolves it.
     */
    public function bankAccount(string $number): string
    {
        return (new IngresoCatalog($this->connection))->bankAccount($number);
    }

    /**
     * The active cash boxes a receipt collected in cash can go into, the
     * primary one first.
     *
     * @return list<Caja>
     */
    public function cashBoxes(): array
    {
        return (new CajaRepository($this->connection))->active();
    }

    /**
     * The active cash box chosen on the screen, whose account the receipt
     * debits.
     *
     * @throws InvalidReciboCaja when there is no such active box
     */
    public function cashBox(?int $id): Caja
    {
        $cashBox = $id === null ? null : (new CajaRepository($this->connection))->findActive($id);
        if ($cashBox === null) {
            throw new InvalidReciboCaja('La caja elegida no existe o está inactiva; elija otra.');
        }

        return $cashBox;
    }

    /**
     * Whether the environmental surcharge is collected with the property tax
     * (`tesoparametros.cobro_ambiental`), which takes it off the property
     * tax's budget line.
     */
    public function chargesEnvironmentalSurcharge(): bool
    {
        return ($this->lastParameters()['cobro_ambiental'] ?? '') === 'S';
    }

    /**
     * The charge per receipt of a year: the last COBRO_RECIBOS row of type
     * 'S' for it, or none.
     */
    public function receiptFee(string $year): CobroRecibo
    {
        $rows = Query::select(
            $this->connection,
            "SELECT valor_inicial, valor_final, tipo FROM dominios WHERE nombre_dominio = 'COBRO_RECIBOS' AND descripcion_valor = ? AND tipo = 'S'",
            [$year],
        );
        if ($rows === []) {
            return CobroRecibo::none();
        }
        $row = $rows[array_key_last($rows)];

        return new CobroRecibo((string) $row['valor_inicial'], (string) $row['valor_final'], $row['tipo'] === 'S');
    }

    /**
     * The name of an income (`tesoingresos`), as buscaingreso() gave it: the
     * last active row's.
     */
    public function incomeName(string $code): string
    {
        $rows = Query::select($this->connection, "SELECT nombre FROM tesoingresos WHERE codigo = ? AND estado = 'S'", [$code]);

        return $rows === [] ? '' : (string) $rows[array_key_last($rows)]['nombre'];
    }

    /**
     * The budget section the receipt's budget lines take when their income
     * has none: the first one of the cost centers, two digits.
     */
    public function defaultBudgetSection(): string
    {
        $section = Query::select($this->connection, 'SELECT id_sp FROM centrocostos_seccionpresupuestal ORDER BY id ASC LIMIT 1')[0]['id_sp'] ?? '';

        return str_pad((string) $section, 2, '0', STR_PAD_LEFT);
    }

    /**
     * The bank accounts of the picker (cuentasbancarias-ventana02.php), the
     * same the goods and services receipt lists.
     *
     * @return list<array{holder: string, holder_name: string, account_name: string, account: string, number: string, type: string}>
     */
    public function bankAccounts(string $term = ''): array
    {
        return (new IngresoCatalog($this->connection))->bankAccounts($term);
    }

    /**
     * The settlement a receipt of this type collects and its lines, or
     * notFound() when it is not active. $fiscalYear is the year on the screen
     * (Vigencia); $fee the charge per receipt the screen loaded.
     *
     * @throws InvalidReciboCaja when an industry and commerce settlement has no installments
     */
    public function settlement(TipoRecibo $type, string $number, string $fiscalYear, CobroRecibo $fee): LiquidacionReciboCaja
    {
        $number = trim($number);
        if (preg_match('/^\d+$/', $number) !== 1) {
            return LiquidacionReciboCaja::notFound($type, $number);
        }

        return match ($type) {
            TipoRecibo::PropertyTax => $this->propertyTax($number, $fiscalYear, $fee),
            TipoRecibo::IndustryAndCommerce => $this->industryAndCommerce($number, $fiscalYear, $fee),
            TipoRecibo::Other => $this->otherCollection($number, $fiscalYear, $fee),
        };
    }

    /**
     * The name of a property's first owner in the AMS v0.1 tables, which the
     * screen showed as the taxpayer.
     */
    public function ownerName(string $cadastralCode): string
    {
        $property = Query::select($this->connection, 'SELECT id FROM predios WHERE codigo_catastro = ? LIMIT 1', [$cadastralCode])[0]['id'] ?? null;
        if ($property === null) {
            return '';
        }

        return (string) (Query::select($this->connection, 'SELECT nombre_propietario FROM predio_propietarios WHERE predio_id = ? LIMIT 1', [(string) $property])[0]['nombre_propietario'] ?? '');
    }

    /**
     * The property tax income of a year: 01 (urban) or 03 (rural, a
     * cadastral code starting with 00) for the year on the screen, 02 or 04
     * for the others.
     */
    public static function propertyTaxIncome(string $cadastralCode, bool $isCurrentYear): string
    {
        if (str_starts_with($cadastralCode, '00')) {
            return $isCurrentYear ? '03' : '04';
        }

        return $isCurrentYear ? '01' : '02';
    }

    /**
     * Whether a settled year is the one on the screen, compared as the
     * screen compared them (numeric strings by value).
     */
    public static function isSameYear(string $year, string $fiscalYear): bool
    {
        return $year == $fiscalYear;
    }

    /**
     * The `tesoingresos_predial` row of a code: its code and name, empty when
     * there is none.
     *
     * @return array{code: string, name: string}
     */
    public function propertyTaxIncomeRow(string $code): array
    {
        $row = Query::select($this->connection, 'SELECT codigo, nombre FROM tesoingresos_predial WHERE codigo = ? LIMIT 1', [$code])[0] ?? null;

        return ['code' => (string) ($row['codigo'] ?? ''), 'name' => (string) ($row['nombre'] ?? '')];
    }

    /**
     * The lines a property tax settlement is collected with: one per active
     * year, with its total.
     *
     * @return list<array{year: string, value: string, cadastral_code: string}>
     */
    public function propertyTaxYears(string $number): array
    {
        return array_map(
            fn (array $row): array => ['year' => (string) $row['vigliquidada'], 'value' => (string) $row['totaliquidavig'], 'cadastral_code' => (string) $row['codigocatastral']],
            Query::select(
                $this->connection,
                "SELECT tb1.vigliquidada, CAST(tb1.totaliquidavig AS CHAR) AS totaliquidavig, tb2.codigocatastral
                   FROM tesoliquidapredial_det AS tb1, tesoliquidapredial AS tb2
                  WHERE tb1.idpredial = ? AND tb1.idpredial = tb2.idpredial AND tb1.estado = 'S'",
                [$number],
            ),
        );
    }

    private function propertyTax(string $number, string $fiscalYear, CobroRecibo $fee): LiquidacionReciboCaja
    {
        $rows = Query::select(
            $this->connection,
            "SELECT fecha, codigocatastral, tercero, CAST(totaliquida AS CHAR) AS totaliquida, concepto, ord, tot FROM tesoliquidapredial WHERE idpredial = ? AND estado = 'S'",
            [$number],
        );
        if ($rows === []) {
            return LiquidacionReciboCaja::notFound(TipoRecibo::PropertyTax, $number);
        }
        $row = $rows[array_key_last($rows)];
        $cadastralCode = (string) $row['codigocatastral'];

        $lines = $this->feeLines($fee, $fiscalYear);
        foreach ($this->propertyTaxYears($number) as $year) {
            $income = $this->propertyTaxIncomeRow(self::propertyTaxIncome($year['cadastral_code'], self::isSameYear($year['year'], $fiscalYear)));
            $lines[] = new ReciboCajaLine($income['code'], $income['name'].' '.$year['year'], $year['value']);
        }

        return new LiquidacionReciboCaja(
            TipoRecibo::PropertyTax,
            $number,
            true,
            "{$row['concepto']} Cod Catastral No {$cadastralCode} {$row['ord']} {$row['tot']}",
            (string) $row['totaliquida'],
            (string) $row['tercero'],
            $this->ownerName($cadastralCode),
            '1',
            '1',
            '',
            $lines,
            (string) $row['fecha'],
        );
    }

    private function industryAndCommerce(string $number, string $fiscalYear, CobroRecibo $fee): LiquidacionReciboCaja
    {
        $rows = Query::select(
            $this->connection,
            "SELECT fecha, ageliquidado, tercero, CAST(valortotal AS CHAR) AS valortotal, ncuotas, pagos, tipoingreso FROM tesoindustria WHERE id_industria = ? AND estado = 'S'",
            [$number],
        );
        if ($rows === []) {
            return LiquidacionReciboCaja::notFound(TipoRecibo::IndustryAndCommerce, $number);
        }
        $row = $rows[array_key_last($rows)];
        $installments = (string) $row['ncuotas'];
        $taxType = (string) $row['tipoingreso'];
        if ((float) $installments == 0) {
            throw new InvalidReciboCaja("La liquidación de industria y comercio {$number} no tiene cuotas.");
        }

        $lines = $this->feeLines($fee, $fiscalYear);
        $income = Query::select($this->connection, 'SELECT codigo, nombre FROM tesoingresos_ica WHERE codigo = ? LIMIT 1', [$taxType])[0] ?? null;
        foreach ($rows as $settlement) {
            $lines[] = new ReciboCajaLine((string) ($income['codigo'] ?? ''), (string) ($income['nombre'] ?? ''), (string) ($settlement['valortotal'] / $installments));
        }

        return new LiquidacionReciboCaja(
            TipoRecibo::IndustryAndCommerce,
            $number,
            true,
            'Liquidacion Industria y Comercio avisos y tableros - '.$row['ageliquidado'],
            (string) $row['valortotal'],
            (string) $row['tercero'],
            $this->names->thirdParty((string) $row['tercero']),
            (string) ((int) $row['pagos'] + 1),
            $installments,
            $taxType,
            $lines,
            (string) $row['fecha'],
        );
    }

    private function otherCollection(string $number, string $fiscalYear, CobroRecibo $fee): LiquidacionReciboCaja
    {
        $rows = Query::select(
            $this->connection,
            "SELECT fecha, tercero, CAST(valortotal AS CHAR) AS valortotal, concepto FROM tesorecaudos WHERE id_recaudo = ? AND estado = 'S'",
            [$number],
        );
        if ($rows === []) {
            return LiquidacionReciboCaja::notFound(TipoRecibo::Other, $number);
        }
        $row = $rows[array_key_last($rows)];

        $lines = $this->feeLines($fee, $fiscalYear);
        $details = Query::select($this->connection, "SELECT ingreso, CAST(valor AS CHAR) AS valor FROM tesorecaudos_det WHERE id_recaudo = ? AND estado = 'S'", [$number]);
        foreach ($details as $detail) {
            $name = Query::select($this->connection, 'SELECT nombre FROM tesoingresos WHERE codigo = ? LIMIT 1', [(string) $detail['ingreso']])[0]['nombre'] ?? '';
            $lines[] = new ReciboCajaLine((string) $detail['ingreso'], (string) $name, (string) $detail['valor']);
        }

        return new LiquidacionReciboCaja(
            TipoRecibo::Other,
            $number,
            true,
            (string) $row['concepto'],
            (string) $row['valortotal'],
            (string) $row['tercero'],
            $this->names->thirdParty((string) $row['tercero']),
            lines: $lines,
            date: (string) $row['fecha'],
        );
    }

    /**
     * The charge per receipt as the first line, when the year has one.
     *
     * @return list<ReciboCajaLine>
     */
    private function feeLines(CobroRecibo $fee, string $fiscalYear): array
    {
        if (! $fee->applies) {
            return [];
        }

        return [new ReciboCajaLine($fee->incomeCode, $this->incomeName($fee->incomeCode).' '.$fiscalYear, $fee->value)];
    }

    /**
     * @return array<string, mixed>
     */
    private function lastParameters(): array
    {
        $rows = Query::select($this->connection, 'SELECT cobro_ambiental FROM tesoparametros');

        return $rows === [] ? [] : $rows[array_key_last($rows)];
    }
}
