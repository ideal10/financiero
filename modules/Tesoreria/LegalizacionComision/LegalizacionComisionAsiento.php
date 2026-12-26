<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LegalizacionComision;

use Modules\Contabilidad\Comprobante\ComprobanteLine;

/**
 * El comprobante de una legalización, dos líneas por gasto como antes: débito a la
 * cuenta del concepto con el tercero del gasto, y crédito a la cuenta por cobrar
 * de la obligación con el beneficiario; las dos en el centro de costo de la
 * obligación.
 */
final readonly class LegalizacionComisionAsiento
{
    public const string NO_ACCOUNT = 'La obligación no tiene cuenta contable débito: no se puede contabilizar su legalización.';

    public const string TOO_HIGH = 'Los gastos suman $%s y solo quedan $%s por legalizar.';

    public const string TOO_EARLY = 'La fecha no puede ser anterior a la de la obligación (%s).';

    public function __construct(private LegalizacionComisionCatalog $catalog)
    {
    }

    /**
     * Revisa la legalización contra su obligación y arma sus líneas. Los errores
     * son los mismos en la vista previa y al guardar.
     *
     * @return array{accounts: list<string>, lines: list<ComprobanteLine>} la cuenta de cada gasto y el comprobante
     *
     * @throws InvalidLegalizacionComision
     */
    public function of(LegalizacionComision $settlement, ObligacionComision $obligation): array
    {
        if ($settlement->date < $obligation->date) {
            throw new InvalidLegalizacionComision(sprintf(self::TOO_EARLY, self::dmy($obligation->date)));
        }
        if (round($settlement->total() - $obligation->balance(), 2) > 0) {
            throw new InvalidLegalizacionComision(sprintf(self::TOO_HIGH, number_format($settlement->total(), 2), number_format($obligation->balance(), 2)));
        }
        ['account' => $receivable, 'cost_center' => $costCenter] = $this->catalog->obligationAccount($obligation->number);
        if ($receivable === '') {
            throw new InvalidLegalizacionComision(self::NO_ACCOUNT);
        }

        $accounts = $lines = [];
        foreach ($settlement->expenses as $expense) {
            $account = $this->catalog->expenseAccount($expense->concept, $costCenter, $settlement->date);
            if ($account === '') {
                throw new InvalidLegalizacionComision(sprintf(
                    'El concepto %s - %s no tiene una cuenta contable vigente al %s. Corríjalo en Contabilidad › Programación contable › Tesorería › Legalización.',
                    $expense->concept,
                    $expense->conceptName,
                    self::dmy($settlement->date),
                ));
            }
            $detail = "Legalizacion comision por concepto {$expense->conceptName}";
            $accounts[] = $account;
            $lines[] = ComprobanteLine::of($account, $expense->thirdParty, $costCenter, $detail, $expense->value, 0.0);
            $lines[] = ComprobanteLine::of($receivable, $obligation->thirdParty, $costCenter, $detail, 0.0, $expense->value);
        }

        return ['accounts' => $accounts, 'lines' => $lines];
    }

    private static function dmy(string $date): string
    {
        return implode('/', array_reverse(explode('-', $date)));
    }
}
