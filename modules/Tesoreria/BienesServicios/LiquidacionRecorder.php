<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\RetencionPago\CuentasConcepto;
use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use Modules\Tesoreria\RetencionPago\Reparto;
use Modules\Tesoreria\RetencionPago\RetencionDefinicion;
use Modules\Tesoreria\RetencionPago\RetencionDefiniciones;
use Modules\Tesoreria\RetencionPago\RetencionParametrizacionCheck;
use App\Audit\AuditContext;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * Saves a goods and services settlement as the Guardar button of
 * teso-liquidabienesservicios.php did: its voucher (type 41) with the
 * causation, VAT and withholding lines, the settlement, its incomes and its
 * withholdings.
 *
 * It writes the same rows as the legacy screen, including what the legacy
 * screen got wrong (see docs/es/tesoreria/liquidacion-bienes-servicios.md): the voucher
 * takes every parametrization of the accounting concept dated before the
 * settlement and credits the VAT and the withholdings to the debit account of
 * the causation.
 *
 * Diferencias deliberadas: el IVA de cada línea depende de su propio ingreso
 * (la legacy usaba el del último que se consultó), y con causación un ingreso
 * sin cuentas, o un IVA sin cuenta, se rechaza (la legacy guardaba la
 * liquidación sin comprobante, o la línea con la cuenta en blanco).
 *
 * Las retenciones sí se corrigieron: cada una se reparte entre las líneas de
 * la liquidación y entre las de su parametrización (Reparto), con la cuenta
 * vigente en la fecha. La legacy contabilizaba el valor completo en cada
 * línea, solo con la primera línea de la retención y con cuenta en blanco si
 * no la encontraba; ahora se rechaza con lo que falta.
 *
 * Unlike the legacy screen, everything is saved in one transaction and the
 * voucher goes through ComprobanteStore: its header totals are the sums of its
 * lines, a settlement whose lines do not balance (e.g. a concept with two
 * debit parametrizations) is refused, and a settlement without causation
 * saves no empty voucher.
 */
final class LiquidacionRecorder
{
    public const int VOUCHER_TYPE = 41;

    public const string NO_CAUSATION_ACCOUNT = 'La retención %s no se puede contabilizar: el ingreso %s no tiene cuenta débito de causación.';

    public const string NO_ACCOUNTS = 'El ingreso %s no tiene cuentas de causación para el centro de costo %s en esa fecha (concepto contable %s). Revíselas en la programación contable, o elija No en Causación contable.';

    public const string NO_VAT_ACCOUNT = 'El IVA del ingreso %s no se puede contabilizar: falta la cuenta crédito del concepto de IVA %s, o la débito de la causación, para el centro de costo %s.';

    public function __construct(
        private readonly mysqli $connection,
        private readonly PeriodoCerrado $closedPeriod,
        private readonly LiquidacionCatalog $catalog,
    ) {
    }

    /**
     * @return int the settlement's number
     *
     * @throws InvalidLiquidacion when the date is in a period closed to the user, or an income has no accounts
     * @throws InvalidRetencionPago si una retención está mal parametrizada
     * @throws InvalidComprobanteWrite when the voucher store refuses the voucher
     */
    public function record(Liquidacion $settlement, string $user, ?AuditContext $audit = null): int
    {
        if (! $this->closedPeriod->isOpenFor($user, $settlement->date)) {
            throw new InvalidLiquidacion('No Tiene los Permisos para Modificar este Documento');
        }

        $this->connection->begin_transaction();
        try {
            $number = $this->save($settlement, $user, $audit);
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return $number;
    }

    /**
     * Las líneas del comprobante de la liquidación, sin guardar nada: las
     * que escribe record() y las que muestra la pantalla antes de guardar.
     * Vacía sin causación.
     *
     * @return list<ComprobanteLine>
     *
     * @throws InvalidLiquidacion si a un ingreso o a su IVA le faltan cuentas
     * @throws InvalidRetencionPago si una retención está mal parametrizada
     */
    public function voucherLines(Liquidacion $settlement): array
    {
        if (! $settlement->hasCausation()) {
            return [];
        }
        $lines = [];
        $withholdings = $this->withholdingsByLine($settlement);
        foreach ($settlement->lines as $index => $line) {
            array_push($lines, ...$this->bookLine($settlement, $line, $withholdings[$index] ?? []));
        }

        return $lines;
    }

    private function save(Liquidacion $settlement, string $user, ?AuditContext $audit): int
    {
        $number = $this->catalog->nextNumber();
        $concept = $settlement->savedConcept();
        $total = $settlement->netTotal();

        $voucherLines = $this->voucherLines($settlement);
        if ($voucherLines !== []) {
            (new ComprobanteStore($this->connection))->create(
                self::VOUCHER_TYPE,
                $number,
                $settlement->date,
                $concept,
                $voucherLines,
                CabeceraTotals::DebitCredit,
                WriteGuard::forUser($this->closedPeriod, $user),
            );
        }

        Query::execute(
            $this->connection,
            "INSERT INTO tesobienesservicios (id_recaudo, id_comp, fecha, vigencia, tercero, valortotal, concepto, estado, cc, tipo_causacion)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'S', ?, ?)",
            [$number, $number, $settlement->date, $settlement->fiscalYear, $settlement->thirdParty, $total, $concept, $settlement->costCenter, $settlement->causation],
        );
        foreach ($settlement->lines as $line) {
            Query::execute(
                $this->connection,
                "INSERT INTO tesobienesservicios_det (id_recaudo, ingreso, valor, estado, cc, fuente, iva, cod_iva) VALUES (?, ?, ?, 'S', ?, ?, ?, ?)",
                [$number, $line->incomeCode, $line->netValue, $line->costCenter, $line->source, $line->vatValue, $line->vatCode],
            );
        }
        foreach ($settlement->withholdings as $withholding) {
            // The legacy insert failed silently on a withholding listed twice (same key).
            Query::execute(
                $this->connection,
                "INSERT IGNORE INTO tesobienesservicios_retenciones (id_retencion, id_orden, porcentaje, valor, estado, causacion, pasa_ppto)
                 VALUES (?, ?, ?, ?, 'S', '', '')",
                [$withholding->id, $number, $withholding->percentage, $withholding->value],
            );
        }
        if ($audit !== null) {
            (new AuditLog($this->connection))->record(LiquidacionAudit::created($audit, $number, $settlement));
        }

        return $number;
    }

    /**
     * @param  list<array{definition: RetencionDefinicion, value: float}>  $withholdings  lo que se retiene en la línea
     * @return list<ComprobanteLine>
     */
    private function bookLine(Liquidacion $settlement, LiquidacionLine $line, array $withholdings): array
    {
        $name = strtoupper($line->incomeName);
        $lines = [];

        // The account the VAT and the withholdings are credited to: the last debit account of the causation.
        $debitAccount = '';
        $causation = Query::select(
            $this->connection,
            "SELECT cuenta, cc, debito FROM conceptoscontables_det
              WHERE modulo = '4' AND tipo = 'C' AND fechainicial < ? AND cc = ? AND codigo = ? AND cuenta != ''
              ORDER BY fechainicial ASC",
            [$settlement->date, $line->costCenter, $line->accountingConcept],
        );
        if ($causation === []) {
            throw new InvalidLiquidacion(sprintf(self::NO_ACCOUNTS, $line->incomeCode.' - '.$line->incomeName, $line->costCenter, $line->accountingConcept !== '' ? $line->accountingConcept : 'sin definir'));
        }
        foreach ($causation as $row) {
            $isDebit = $row['debito'] === 'S';
            if ($isDebit) {
                $debitAccount = (string) $row['cuenta'];
            }
            $lines[] = $this->voucherLine($settlement, (string) $row['cuenta'], (string) $row['cc'], 'Causacion '.$name, $isDebit ? $line->netValue : 0.0, $isDebit ? 0.0 : $line->netValue);
        }

        if ($line->vatValue > 0) {
            $rate = (float) ($this->catalog->vatConcept($line->vatCode)['percentage'] ?? 0);
            $vat = round($line->netValue * ($rate / 100), 2);
            if ($vat > 0) {
                $vatAccount = Query::select(
                    $this->connection,
                    "SELECT cuenta, cc FROM conceptoscontables_det
                      WHERE credito = 'S' AND modulo = '4' AND tipo = 'IG' AND fechainicial < ? AND cc = ? AND codigo = ? AND cuenta != ''
                      ORDER BY fechainicial ASC LIMIT 1",
                    [$settlement->date, $line->costCenter, $line->vatCode],
                )[0] ?? [];
                if ($vatAccount === [] || $debitAccount === '') {
                    throw new InvalidLiquidacion(sprintf(self::NO_VAT_ACCOUNT, $line->incomeCode.' - '.$line->incomeName, $line->vatCode, $line->costCenter));
                }
                $detail = 'IVA '.$line->vatCode.' '.$name;
                $lines[] = $this->voucherLine($settlement, (string) $vatAccount['cuenta'], (string) $vatAccount['cc'], $detail, 0.0, $vat);
                $lines[] = $this->voucherLine($settlement, $debitAccount, (string) $vatAccount['cc'], $detail, $vat, 0.0);
            }
        }

        return [...$lines, ...$this->bookWithholdings($settlement, $line, $withholdings, $debitAccount)];
    }

    /**
     * Lo que se retiene en una línea de la liquidación: débito a la cuenta
     * del concepto de ingreso de cada línea de la retención, según su
     * porcentaje, y crédito a la cuenta débito de la causación.
     *
     * @param  list<array{definition: RetencionDefinicion, value: float}>  $withholdings  lo que toca a esta línea
     * @return list<ComprobanteLine>
     *
     * @throws InvalidRetencionPago si no hay cuenta débito vigente
     */
    private function bookWithholdings(Liquidacion $settlement, LiquidacionLine $line, array $withholdings, string $debitAccount): array
    {
        $accounts = CuentasConcepto::forMysqli($this->connection);
        $lines = [];
        foreach ($withholdings as ['definition' => $definition, 'value' => $value]) {
            $detail = 'Retención '.$definition->code.' '.strtoupper($line->incomeName);
            foreach (Reparto::of($value, $definition->percentages(), 100.0) as $index => $share) {
                if ($share <= 0) {
                    continue;
                }
                if ($debitAccount === '') {
                    throw new InvalidRetencionPago(sprintf(self::NO_CAUSATION_ACCOUNT, $definition->label(), $line->incomeName));
                }
                $account = $accounts->require($definition, CuentasConcepto::INCOME, $definition->lines[$index]->incomeConcept, $line->costCenter, $settlement->date, debit: true, strict: true);
                $lines[] = $this->voucherLine($settlement, $account, $line->costCenter, $detail, $share, 0.0);
                $lines[] = $this->voucherLine($settlement, $debitAccount, $line->costCenter, $detail, 0.0, $share);
            }
        }

        return $lines;
    }

    /**
     * Las retenciones con valor, repartidas entre las líneas de la liquidación
     * según lo que vale cada una.
     *
     * @return array<int, list<array{definition: RetencionDefinicion, value: float}>> por línea
     *
     * @throws InvalidRetencionPago si una no existe o está mal parametrizada
     */
    private function withholdingsByLine(Liquidacion $settlement): array
    {
        $definitions = RetencionDefiniciones::forMysqli($this->connection);
        $byLine = [];
        $used = [];
        foreach ($settlement->withholdings as $withholding) {
            if ($withholding->value <= 0) {
                continue;
            }
            $used[] = $definition = $definitions->byId($withholding->id) ?? throw new InvalidRetencionPago("La retención {$withholding->name} no existe.");
            foreach (Reparto::of($withholding->value, array_map(static fn (LiquidacionLine $line): float => $line->netValue, $settlement->lines)) as $index => $value) {
                $byLine[$index][] = ['definition' => $definition, 'value' => $value];
            }
        }
        RetencionParametrizacionCheck::forMysqli($this->connection)->assertUsable($used, checksBudget: false);

        return $byLine;
    }

    private function voucherLine(Liquidacion $settlement, string $account, string $costCenter, string $detail, float $debit, float $credit): ComprobanteLine
    {
        return ComprobanteLine::of($account, $settlement->thirdParty, $costCenter, $detail, $debit, $credit);
    }
}
