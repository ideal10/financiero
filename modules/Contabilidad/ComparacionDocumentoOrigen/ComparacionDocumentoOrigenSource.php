<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionDocumentoOrigen;

/**
 * The comparisons of an accounting voucher with the voucher of its source
 * document that the Comparar ... screens of the source document family list:
 * the movements of one account, each voucher next to the vouchers of the
 * document it comes from or gives rise to.
 *
 * The value is what the screens post as `fuente`.
 */
enum ComparacionDocumentoOrigenSource: string
{
    /** Comparar ingresos liquidación - recaudo transferencia o ingresos internos (cont-comparacion-liquidacion_ingresos.php). */
    case IncomeSettlement = 'liquidacion-ingresos';

    /** Comparar liquidación ingresos - recibos de caja (cont-comparacion-liquidacion_ingresosb.php). */
    case IncomeSettlementReceipt = 'liquidacion-ingresos-recibos';

    /** Comparar obligación - egresos (cont-comparacion-liquidacion_egreso.php). */
    case PayableDisbursement = 'obligacion-egresos';

    /** Comparar egresos - obligación (cont-comparacion-egreso_liquidacion.php). */
    case DisbursementPayable = 'egresos-obligacion';

    /** Comparar nómina - egresos hasta 2025 (cont-comparacion-nomina_egreso_Old.php). */
    case PayrollDisbursementUntil2025 = 'nomina-egresos-hasta-2025';

    /** Comparar nómina - egresos 2026 (cont-comparacion-nomina_egreso.php). */
    case PayrollDisbursement = 'nomina-egresos';

    /**
     * The title of the screen and of the Excel, as the menu names the option.
     */
    public function title(): string
    {
        return match ($this) {
            self::IncomeSettlement => 'Comparar ingresos liquidación - recaudo transferencia o ingresos internos',
            self::IncomeSettlementReceipt => 'Comparar liquidación ingresos - recibos de caja',
            self::PayableDisbursement => 'Comparar obligación - egresos',
            self::DisbursementPayable => 'Comparar egresos - obligación',
            self::PayrollDisbursementUntil2025 => 'Comparar nómina - egresos hasta 2025',
            self::PayrollDisbursement => 'Comparar nómina - egresos 2026',
        };
    }

    /**
     * The last segment of the screen's route
     * (contabilidad/herramientas/estado-comprobantes/{segment}).
     */
    public function routeSegment(): string
    {
        return match ($this) {
            self::IncomeSettlement => 'comparar-liquidacion-ingresos',
            self::IncomeSettlementReceipt => 'comparar-liquidacion-ingresos-recibos',
            self::PayableDisbursement => 'comparar-obligacion-egresos',
            self::DisbursementPayable => 'comparar-egresos-obligacion',
            self::PayrollDisbursementUntil2025 => 'comparar-nomina-egresos-hasta-2025',
            self::PayrollDisbursement => 'comparar-nomina-egresos',
        };
    }

    /**
     * The name of the downloaded Excel.
     */
    public function fileName(): string
    {
        return str_replace('-', '_', $this->routeSegment()).'.xlsx';
    }

    /**
     * The groups of the Tipo filter: the value the screen posts as `tipoB`
     * and, for each, its label and the voucher types of the account's
     * movements that are listed (the others are dropped). The payroll screens
     * have no Tipo filter and list every movement.
     *
     * @return array<string, array{label: string, types: list<int>}>
     */
    public function groups(): array
    {
        return match ($this) {
            self::IncomeSettlement => [
                '1' => ['label' => '1 - Recaudo Transferencia', 'types' => [28, 14]],
                '2' => ['label' => '2 - Ingresos Internos', 'types' => [26, 25]],
            ],
            self::IncomeSettlementReceipt => [
                '1' => ['label' => '1 - Reconocimiento Predial', 'types' => [1, 5]],
                '2' => ['label' => '2 - Reconocimiento ICA', 'types' => [3, 5]],
                '3' => ['label' => '3 - Otros Ingresos', 'types' => [2, 5]],
            ],
            self::PayableDisbursement => [
                '1' => ['label' => '1 - Cuentas por pagar', 'types' => [11, 6]],
            ],
            self::DisbursementPayable => [
                '1' => ['label' => '1 - Egresos', 'types' => [11, 6]],
            ],
            self::PayrollDisbursementUntil2025, self::PayrollDisbursement => [],
        };
    }

    public function isPayroll(): bool
    {
        return $this === self::PayrollDisbursementUntil2025 || $this === self::PayrollDisbursement;
    }

    /**
     * Whether the movements are read with the legacy query that leaves out
     * the vouchers whose cancellation voucher (6 and 2006, 11 and 2011) is
     * active.
     */
    public function dropsCancelledPairs(): bool
    {
        return $this === self::PayableDisbursement || $this === self::DisbursementPayable;
    }

    /**
     * Whether the movements carry the bodega and cadastral columns of the
     * 2026 payroll page.
     */
    public function usesCadastralColumns(): bool
    {
        return $this === self::PayrollDisbursement;
    }

    /**
     * Whether the Tipo comp column starts with the position of the movement
     * in the list (the settlement page printed it).
     */
    public function showsPosition(): bool
    {
        return $this === self::IncomeSettlement;
    }

    /**
     * Whether the screen has the Saldo anterior and Saldo final columns.
     */
    public function hasBalances(): bool
    {
        return $this->isPayroll();
    }

    /**
     * The heading of the column that lists the numbers of the vouchers the
     * movement is compared with.
     */
    public function crossedLabel(): string
    {
        return match ($this) {
            self::IncomeSettlement => 'Recaudo',
            self::IncomeSettlementReceipt => 'Recibo de caja',
            self::PayableDisbursement, self::PayrollDisbursementUntil2025, self::PayrollDisbursement => 'Egreso',
            self::DisbursementPayable => 'Obligación',
        };
    }

    /**
     * The statuses a row can take, for the legend.
     *
     * @return list<ComparacionDocumentoOrigenStatus>
     */
    public function statuses(): array
    {
        return $this->isPayroll() ? [ComparacionDocumentoOrigenStatus::OtherType] : [];
    }

    /**
     * The sentence shown when the account has no movements to list.
     */
    public function emptyMessage(): string
    {
        return 'No hay movimientos de la cuenta en el periodo.';
    }
}
