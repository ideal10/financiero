<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Reflejo\ReciboCaja;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Reflejo\ComprobanteReflector;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteDraft;
use Modules\Contabilidad\Comprobante\ComprobanteGuardado;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use Modules\Tesoreria\ReciboCaja\CuentaRecaudo;
use Modules\Tesoreria\ReciboCaja\ReciboCajaQueries;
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
final class ReciboCajaReflector
{
    public const int VOUCHER_TYPE = 5;

    public const string FUNCTION_NAME = 'Reflejar recibo de caja';

    public const string MISSING_DATA = 'Faltan datos para poder reflejar';

    public const string CLOSED_PERIOD = 'No Tiene los Permisos para Modificar este Documento';

    public const string UNKNOWN_TYPE = 'El recibo no tiene un tipo de recaudo que se pueda reflejar.';

    public const string ADJUSTED = 'El recibo tiene mayor o menor valor pagado, o entró en varias cuentas: su comprobante no se puede armar de nuevo desde aquí. Si está mal, anule el recibo y hágalo de nuevo.';

    public const string REFLECTED = 'Se reflejó de manera correcta el recibo de caja';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  string  $userFiscalYear  the year the administrator gave the user (UserFiscalYear)
     * @return array{status: bool, msg: string}
     */
    public function reflect(ReciboReflejado $receipt, string $userDocument, string $userFiscalYear, AuditContext $audit): array
    {
        if ($receipt->missingData()) {
            return ['status' => false, 'msg' => self::MISSING_DATA];
        }
        if (! (new PeriodoCerrado($this->connection))->isOpenFor($userDocument, $receipt->date)) {
            return ['status' => false, 'msg' => self::CLOSED_PERIOD];
        }

        if ($this->isAdjusted($receipt->number)) {
            return ['status' => false, 'msg' => self::ADJUSTED];
        }

        $ledger = new ReciboCajaQueries($this->connection);
        try {
            $result = match ($receipt->collectionType) {
                ReciboReflejado::PROPERTY_TAX => (new ReflejoPredial($ledger))->post($receipt, $userFiscalYear),
                ReciboReflejado::INDUSTRY_AND_COMMERCE => (new ReflejoIndustriaComercio($ledger))->post($receipt),
                ReciboReflejado::OTHER_COLLECTIONS => (new ReflejoOtrosRecaudos($ledger))->post($receipt),
                default => null,
            };
        } catch (InvalidComprobanteWrite $e) {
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
     * Si su comprobante no sale solo de la liquidación (PagoRecibo): armarlo de
     * nuevo perdería la diferencia o el reparto entre cuentas.
     */
    private function isAdjusted(int $number): bool
    {
        return Query::select(
            $this->connection,
            "SELECT 1 FROM tesoreciboscaja r WHERE r.id_recibos = ? AND (r.ajuste_tipo <> '' OR EXISTS (SELECT 1 FROM ".CuentaRecaudo::TABLE.' c WHERE c.id_recibo = r.id_recibos))',
            [$number],
        ) !== [];
    }

    /**
     * @param  list<ReciboReflejadoLine>  $appendedDetail
     */
    public static function auditEntry(AuditContext $context, ReciboReflejado $receipt, array $appendedDetail = []): AuditEntry
    {
        $header = [
            'Recibo' => (string) $receipt->number,
            'Fecha' => $receipt->date,
            'Vigencia' => $receipt->fiscalYear,
            'Estado' => $receipt->statusLabel,
            'Recaudo' => $receipt->collectionTypeLabel(),
        ];
        if ($receipt->collectionType === ReciboReflejado::PROPERTY_TAX) {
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
                array_map(fn (ReciboReflejadoLine $line): array => [$line->code, $line->name, number_format($line->value, 2, ',', '.')], [...$receipt->lines, ...$appendedDetail]),
            ),
        );
    }

    /**
     * @return array{status: bool, msg: string}
     */
    private function write(ReciboReflejado $receipt, ReflejoResult $result, string $userDocument): array
    {
        $draft = new ComprobanteDraft(new ComprobanteKey(self::VOUCHER_TYPE, $receipt->number), $receipt->date, $receipt->concept, replaces: true);
        foreach ($result->lines as $line) {
            $draft->add($line);
        }
        $previousHeaders = [];
        $alongside = static function (mysqli $connection) use ($receipt, $result, &$previousHeaders): void {
            $previousHeaders = array_map(
                static fn (array $row): string => (string) $row['id_comp'],
                Query::select($connection, 'SELECT CAST(id_comp AS CHAR) AS id_comp FROM comprobante_cab WHERE tipo_comp = ? AND numerotipo = ?', [self::VOUCHER_TYPE, $receipt->number]),
            );
            if ($result->pointsReceiptsAtNumber) {
                Query::execute($connection, "UPDATE tesoreciboscaja SET id_comp = ? WHERE id_recaudo = ? AND tipo = '1'", [$receipt->number, $receipt->settlement]);
            }
        };
        // Rewriting the voucher gives it a new header. The legacy page left
        // tesoreciboscaja.id_comp on the deleted one; the receipts that pointed
        // at it, and the receipt itself, now point at the new header (a property
        // tax receipt of other years keeps pointing at its number, as above).
        $afterWrite = static function (mysqli $connection, ComprobanteGuardado $stored) use ($receipt, $result, &$previousHeaders): void {
            if ($previousHeaders !== []) {
                $placeholders = implode(', ', array_fill(0, count($previousHeaders), '?'));
                Query::execute($connection, "UPDATE tesoreciboscaja SET id_comp = ? WHERE id_comp IN ({$placeholders})", [$stored->headerId, ...$previousHeaders]);
            }
            if (! $result->pointsReceiptsAtNumber) {
                Query::execute($connection, 'UPDATE tesoreciboscaja SET id_comp = ? WHERE id_recibos = ?', [$stored->headerId, $receipt->number]);
            }
        };

        try {
            (new ComprobanteReflector($this->connection))->reflect($draft, $userDocument, $receipt->isVoucherActive, $alongside, $afterWrite);
        } catch (InvalidComprobanteWrite $e) {
            return ['status' => false, 'msg' => $e->getMessage()];
        }

        return ['status' => true, 'msg' => self::REFLECTED];
    }
}
