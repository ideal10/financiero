<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use DateTimeImmutable;
use Illuminate\Database\Connection;

/**
 * What EgresoPdf prints of a saved disbursement, read from the database
 * instead of the fields egresoPdf.php was sent.
 */
final readonly class EgresoImpreso
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  string|null  $mayorSignature  Branding::signaturePath('firma_alcalde.png')
     */
    public function of(EgresoDetail $egreso, ?string $mayorSignature): Egreso
    {
        $data = new EgresoRepository($this->db);
        $madeBy = $data->userName($egreso->login);
        $procurement = $data->procurement($egreso->order, $egreso->orderFiscalYear);
        $contract = (string) $this->db->table('ccpetrp')->where('vigencia', $egreso->orderFiscalYear)->where('consvigencia', $egreso->rp)->value('contrato');
        $beneficiaryAccount = (string) $this->db->table('terceros_cuentasban')->where('cedulanit', $egreso->thirdParty)->value('cuentaban');

        return new Egreso(
            number: (string) $egreso->number,
            date: DateTimeImmutable::createFromFormat('!Y-m-d', $egreso->date)?->format('d/m/Y') ?: $egreso->date,
            fiscalYear: $egreso->orderFiscalYear !== '' ? $egreso->orderFiscalYear : $egreso->fiscalYear,
            paymentOrder: $egreso->order,
            orderAmount: $egreso->grossValue,
            withholdingsAmount: $egreso->withheldValue,
            amountToPay: $egreso->paidValue,
            procurementPlan: $procurement['procurementPlan'],
            procurementMethod: $procurement['procurementMethod'],
            budgetType: $procurement['budgetType'],
            expenseType: $procurement['expenseType'],
            sectorCode: $procurement['sectorCode'],
            sectorName: $procurement['sectorName'],
            isContract: $procurement['isContract'],
            contractNumber: $contract,
            contractType: $procurement['contractType'],
            actNumber: $procurement['actNumber'],
            actDate: $procurement['actDate'],
            entityBankAccount: $egreso->bank['name'].' - '.$egreso->bank['type'].' - '.$egreso->bank['number'],
            paymentMethod: $egreso->paymentType === FormaPago::CHEQUE ? 'CHEQUE: '.$egreso->document : strtoupper($egreso->paymentLabel()),
            beneficiaryName: $egreso->thirdPartyName,
            beneficiaryDocument: $egreso->thirdParty,
            beneficiaryBankAccount: $beneficiaryAccount,
            detail: $egreso->concept,
            withholdings: array_map(fn (array $withholding): array => [
                'name' => $withholding['code'].' - '.$withholding['name'],
                'code' => $withholding['code'],
                'percentage' => (string) $withholding['percentage'],
                'value' => round($withholding['value'], 0),
            ], $egreso->withholdings),
            items: $data->items($egreso->order, $egreso->orderFiscalYear, $egreso->number),
            accountingEntries: $egreso->entries,
            thirdPartyAccounts: $data->thirdPartyAccounts((string) $egreso->number),
            signatories: $data->signatories($egreso->orderFiscalYear, $egreso->thirdParty, $madeBy, $mayorSignature),
            madeBy: $madeBy,
            isActive: $egreso->status === 'S',
            partialNote: $egreso->isPartial() ? 'Pago parcial de una obligación de $'.number_format($egreso->orderValue, 2) : '',
        );
    }
}
