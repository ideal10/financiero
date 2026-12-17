<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Reflejo\ReciboCaja;

use Modules\Contabilidad\ClosedPeriod;
use Modules\Contabilidad\Reflejo\VoucherReflector;
use Modules\Contabilidad\Comprobante\InvalidVoucherWrite;
use Modules\Contabilidad\Comprobante\VoucherDraft;
use Modules\Contabilidad\Comprobante\VoucherKey;
use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use App\Treasury\CashReceipt\CashReceiptLedger;
use mysqli;

/**
 * Writes a cash receipt's voucher (type 5) again from the receipt, as
 * cont-recibocaja-reflejar.php did: it checks the receipt names where the
 * money went and that the user may change documents of its date, books it
 * by collection type, writes the voucher through VoucherStore (with, for a
 * property tax receipt with other years, the receipts of the settlement
 * pointed at its number) and logs the attempt in the audit log, whether
 * the voucher was written or refused.
 */
final class CashReceiptReflector
{
    public const int VOUCHER_TYPE = 5;

    public const string FUNCTION_NAME = 'Reflejar recibo de caja';

    public const string MISSING_DATA = 'Faltan datos para poder reflejar';

    public const string CLOSED_PERIOD = 'No Tiene los Permisos para Modificar este Documento';

    public const string UNKNOWN_TYPE = 'El recibo no tiene un tipo de recaudo que se pueda reflejar.';

    public const string REFLECTED = 'Se reflejó de manera correcta el recibo de caja';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  string  $userFiscalYear  the year the administrator gave the user (UserFiscalYear)
     * @return array{status: bool, msg: string}
     */
    public function reflect(ReflectedReceipt $receipt, string $userDocument, string $userFiscalYear, AuditContext $audit): array
    {
        if ($receipt->missingData()) {
            return ['status' => false, 'msg' => self::MISSING_DATA];
        }
        if (! (new ClosedPeriod($this->connection))->isOpenFor($userDocument, $receipt->date)) {
            return ['status' => false, 'msg' => self::CLOSED_PERIOD];
        }

        $ledger = new CashReceiptLedger($this->connection);
        try {
            $result = match ($receipt->collectionType) {
                ReflectedReceipt::PROPERTY_TAX => (new PropertyTaxReflection($ledger))->post($receipt, $userFiscalYear),
                ReflectedReceipt::INDUSTRY_AND_COMMERCE => (new IndustryAndCommerceReflection($ledger))->post($receipt),
                ReflectedReceipt::OTHER_COLLECTIONS => (new OtherCollectionReflection($ledger))->post($receipt),
                default => null,
            };
        } catch (InvalidVoucherWrite $e) {
            return ['status' => false, 'msg' => $e->getMessage()];
        }

        $response = ['status' => false, 'msg' => self::UNKNOWN_TYPE];
        if ($result !== null) {
            $response = $this->write($receipt, $result, $userDocument);
        }

        (new AuditLog($this->connection))->record(self::auditEntry($audit, $receipt, $result?->appendedDetail ?? []));

        return $response;
    }

    /**
     * @param  list<ReflectedReceiptLine>  $appendedDetail
     */
    public static function auditEntry(AuditContext $context, ReflectedReceipt $receipt, array $appendedDetail = []): AuditEntry
    {
        $header = [
            'Recibo' => (string) $receipt->number,
            'Fecha' => $receipt->date,
            'Vigencia' => $receipt->fiscalYear,
            'Estado' => $receipt->statusLabel,
            'Recaudo' => $receipt->collectionTypeLabel(),
        ];
        if ($receipt->collectionType === ReflectedReceipt::PROPERTY_TAX) {
            $header['Tipo Predial'] = $receipt->propertyTaxKindLabel();
        }
        $header += [
            $receipt->settlementLabel().':' => $receipt->settlement,
            'Recaudado en' => $receipt->mode === 'banco' ? 'banco' : 'caja',
            'Cuenta' => $receipt->bankNumber,
            'Banco' => $receipt->bankName ?? '-',
            'Concepto' => $receipt->concept,
            'Documento' => $receipt->thirdParty,
            'Contribuyente' => $receipt->thirdPartyName,
            'Valor' => $receipt->collectedValue,
        ];

        return new AuditEntry(
            $context,
            AuditAction::Reflect,
            self::FUNCTION_NAME,
            (string) $receipt->number,
            new AuditDetail(
                $header,
                ['Código', 'Ingreso', 'Valor'],
                array_map(fn (ReflectedReceiptLine $line): array => [$line->code, $line->name, number_format($line->value, 2, ',', '.')], [...$receipt->lines, ...$appendedDetail]),
            ),
        );
    }

    /**
     * @return array{status: bool, msg: string}
     */
    private function write(ReflectedReceipt $receipt, ReflectionResult $result, string $userDocument): array
    {
        $draft = new VoucherDraft(new VoucherKey(self::VOUCHER_TYPE, $receipt->number), $receipt->date, $receipt->concept, replaces: true);
        foreach ($result->lines as $line) {
            $draft->add($line);
        }
        $alongside = $result->pointsReceiptsAtNumber
            ? static fn (mysqli $connection) => Query::execute($connection, "UPDATE tesoreciboscaja SET id_comp = ? WHERE id_recaudo = ? AND tipo = '1'", [$receipt->number, $receipt->settlement])
            : null;

        try {
            (new VoucherReflector($this->connection))->reflect($draft, $userDocument, $receipt->isVoucherActive, $alongside);
        } catch (InvalidVoucherWrite $e) {
            return ['status' => false, 'msg' => $e->getMessage()];
        }

        return ['status' => true, 'msg' => self::REFLECTED];
    }
}
