<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionTesoreria;

use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria;
use App\Query;
use App\TenantNetwork;
use Closure;
use mysqli;

/**
 * Builds the Comparar traslados bancarios, pagos recaudos terceros and pagos
 * otros egresos - contabilidad reports with the queries of the legacy
 * screens (`cont-comparartrasladosbancos.php`, `cont-compararrecaudoterceros.php`
 * and `cont-compararotrosegresos.php`, which shared the endpoint
 * `vue/contabilidad/cont-compararotrosegresos.php`): each treasury document of
 * the period next to the debit and credit of its voucher, found by voucher
 * type (see ComparacionTesoreriaSource) and document number. One query per
 * document reads the voucher status and another its sums.
 *
 * Per source, as the legacy endpoint did:
 *
 * - bank transfers (`tesotraslados` with its header): one row per transfer,
 *   from the last id to the first, whose header has an origin (the others are
 *   dropped). The vouchers' lines are those of accounts starting with 1110.
 *   A transfer whose origin is the entity's own unit (the first internal
 *   member of the network) is a SALIDA, compared credit minus debit (an
 *   internal one against both added, and its amount doubled); any other is an
 *   ENTRADA, compared debit minus credit;
 * - third party payments (`tesopagoterceros`): the voucher lines are those of
 *   the payment's bank account; an adjusted payment (ajuste not blank) has
 *   its amount rounded to thousands of pesos;
 * - other disbursements (`tesopagotercerosvigant`): the same without the
 *   adjustment.
 *
 * Whatever the source, the voucher status is N when it does not exist or its
 * status is zero (compared loosely, as the legacy page did), S otherwise; a
 * blank sum is zero; the difference is not rounded; and the row colour comes
 * from the treasury status and that S/N (see ComparacionTesoreriaStatus).
 *
 * The legacy quirks are kept (see docs/es/comparar-tesoreria-contabilidad.md);
 * each has its own test.
 */
final class ComparacionTesoreriaCalculator
{
    private const string TRANSFER_BANK_ACCOUNTS = '1110%';

    private const string INTERNAL_TRANSFER = 'INT';

    private bool $isLocalUnitResolved = false;

    private ?string $localUnit = null;

    /**
     * @param  Closure(): ?string|null  $localUnitResolver  the code of the entity's own unit; by default the first internal member of the tenant network, as the legacy page read it
     */
    public function __construct(private readonly mysqli $entity, private readonly ?Closure $localUnitResolver = null)
    {
    }

    /**
     * @return list<ComparacionTesoreriaEntry>
     */
    public function calculate(ComparacionTesoreriaSource $source, ComparacionBancoEgresoCriteria $criteria): array
    {
        return match ($source) {
            ComparacionTesoreriaSource::BankTransfer => $this->bankTransfers($criteria),
            ComparacionTesoreriaSource::ThirdPartyPayment => $this->thirdPartyPayments($source, $criteria, true),
            ComparacionTesoreriaSource::OtherDisbursement => $this->thirdPartyPayments($source, $criteria, false),
        };
    }

    /**
     * @return list<ComparacionTesoreriaEntry>
     */
    private function bankTransfers(ComparacionBancoEgresoCriteria $criteria): array
    {
        $source = ComparacionTesoreriaSource::BankTransfer;

        /*
         * The legacy query, kept as it is: it groups by the transfer id and
         * selects columns that are not in the group, which a server running
         * ONLY_FULL_GROUP_BY rejects (the production servers do not).
         */
        $transfers = Query::select(
            $this->entity,
            'SELECT T1.id_trasladocab, T1.fecha, T1.ncuentaban1, T1.tipo_traslado, SUM(T1.valor) AS amount, T2.concepto, T2.origen, T2.estado
               FROM tesotraslados AS T1
              INNER JOIN tesotraslados_cab AS T2 ON T1.id_trasladocab = T2.id_consignacion
              WHERE T1.fecha BETWEEN ? AND ?
              GROUP BY T1.id_trasladocab
              ORDER BY T1.id_trasladocab DESC',
            [$criteria->dateFrom, $criteria->dateTo],
        );

        $entries = [];
        foreach ($transfers as $transfer) {
            $origin = (string) ($transfer['origen'] ?? '');
            if ($origin === '') {
                continue;
            }

            $documentId = (string) $transfer['id_trasladocab'];
            $amount = (float) $transfer['amount'];
            $transferType = (string) $transfer['tipo_traslado'];
            $isVoucherActive = $this->isVoucherActive($source, $documentId);
            [$debit, $credit] = $this->sums($source, $documentId, 'cuenta LIKE ?', self::TRANSFER_BANK_ACCOUNTS);

            /* Loose, as the legacy page compared them. */
            if ($origin == $this->localUnit()) {
                $difference = $transferType === self::INTERNAL_TRANSFER ? ($amount * 2) - ($credit + $debit) : $amount - ($credit - $debit);
                $direction = 'SALIDA';
            } else {
                $difference = $amount - ($debit - $credit);
                $direction = 'ENTRADA';
            }

            $entries[] = $this->entry($source, $documentId, (string) $transfer['fecha'], (string) $transfer['estado'], (string) $transfer['ncuentaban1'], null, $transferType, $direction, (string) $transfer['concepto'], $amount, $isVoucherActive, $debit, $credit, $difference);
        }

        return $entries;
    }

    /**
     * @return list<ComparacionTesoreriaEntry>
     */
    private function thirdPartyPayments(ComparacionTesoreriaSource $source, ComparacionBancoEgresoCriteria $criteria, bool $isAdjusted): array
    {
        $payments = $isAdjusted
            ? Query::select(
                $this->entity,
                'SELECT id_pago, fecha, banco, cc, valor, concepto, estado, ajuste
                   FROM tesopagoterceros
                  WHERE fecha BETWEEN ? AND ?
                  ORDER BY id_pago DESC',
                [$criteria->dateFrom, $criteria->dateTo],
            )
            : Query::select(
                $this->entity,
                'SELECT id_pago, fecha, banco, cc, valor, concepto, estado
                   FROM tesopagotercerosvigant
                  WHERE fecha BETWEEN ? AND ?
                  ORDER BY id_pago DESC',
                [$criteria->dateFrom, $criteria->dateTo],
            );

        return array_map(function (array $payment) use ($source, $isAdjusted): ComparacionTesoreriaEntry {
            $documentId = (string) $payment['id_pago'];
            $bankAccount = (string) $payment['banco'];
            $isVoucherActive = $this->isVoucherActive($source, $documentId);
            [$debit, $credit] = $this->sums($source, $documentId, 'cuenta = ?', $bankAccount);

            $amount = (float) $payment['valor'];
            if ($isAdjusted && (string) ($payment['ajuste'] ?? '') !== '') {
                $amount = round($amount / 1000) * 1000;
            }

            return $this->entry($source, $documentId, (string) $payment['fecha'], (string) $payment['estado'], $bankAccount, (string) $payment['cc'], null, null, (string) $payment['concepto'], $amount, $isVoucherActive, $debit, $credit, $amount - ($credit - $debit));
        }, $payments);
    }

    private function entry(ComparacionTesoreriaSource $source, string $documentId, string $date, string $treasuryStatus, string $bankAccount, ?string $costCenter, ?string $transferType, ?string $direction, string $concept, float $amount, bool $isVoucherActive, float $debit, float $credit, float $difference): ComparacionTesoreriaEntry
    {
        return new ComparacionTesoreriaEntry(
            documentId: $documentId,
            date: $date,
            treasuryStatus: $treasuryStatus,
            bankAccount: $bankAccount,
            costCenter: $costCenter,
            transferType: $transferType,
            direction: $direction,
            concept: $concept,
            treasuryAmount: $amount,
            isVoucherActive: $isVoucherActive,
            debit: $debit,
            credit: $credit,
            difference: $difference,
            status: ComparacionTesoreriaStatus::resolve($treasuryStatus, $isVoucherActive, $difference),
            voucherType: $source->voucherType(),
        );
    }

    /**
     * The voucher is active unless it does not exist or its status is zero:
     * the legacy page read the status of the first header it found and
     * compared it loosely against zero, so a missing one (null) is N.
     */
    private function isVoucherActive(ComparacionTesoreriaSource $source, string $documentId): bool
    {
        $header = Query::select(
            $this->entity,
            'SELECT estado FROM comprobante_cab WHERE tipo_comp = ? AND numerotipo = ?',
            [$source->voucherType(), $documentId],
        )[0] ?? null;

        return ! (($header['estado'] ?? null) == 0);
    }

    /**
     * The debit and the credit of the voucher's lines that meet the account
     * condition; a blank sum is zero.
     *
     * @return array{0: float, 1: float}
     */
    private function sums(ComparacionTesoreriaSource $source, string $documentId, string $accountCondition, string $account): array
    {
        $sums = Query::select(
            $this->entity,
            "SELECT SUM(valdebito) AS debit, SUM(valcredito) AS credit FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? AND {$accountCondition}",
            [$source->voucherType(), $documentId, $account],
        )[0] ?? [];

        return [(float) ($sums['debit'] ?? 0), (float) ($sums['credit'] ?? 0)];
    }

    /**
     * The code of the entity's own unit, read once: the first internal member
     * of the tenant network, null when it has none.
     */
    private function localUnit(): ?string
    {
        if (! $this->isLocalUnitResolved) {
            $this->localUnit = $this->localUnitResolver !== null
                ? ($this->localUnitResolver)()
                : (TenantNetwork::members(['type' => 'internal'])[0]['codigo'] ?? null);
            $this->isLocalUnitResolved = true;
        }

        return $this->localUnit;
    }
}
