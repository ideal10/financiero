<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

/**
 * A voucher whose lines are added one document line at a time, as the
 * legacy screens build them (`setComprobanteCab` / `setComprobanteDet`),
 * and written once complete, so ComprobanteStore checks the whole voucher.
 */
final class ComprobanteDraft
{
    /** @var list<ComprobanteLine> */
    private array $lines = [];

    /**
     * @param  bool  $replaces  whether it replaces the stored voucher of its type and number (the legacy "reflejar")
     */
    public function __construct(
        public readonly ComprobanteKey $key,
        public readonly string $date,
        public readonly string $concept,
        public readonly bool $replaces = false,
    ) {
    }

    public function add(ComprobanteLine $line): void
    {
        $this->lines[] = $line;
    }

    /**
     * Adds one line per account of an accounting concept, as
     * setComprobanteDet() booked them: the whole amount on the debit side of
     * an account marked `debito = 'S'` and on the credit side of any other.
     *
     * @param  iterable<array{cuenta?: mixed, debito?: mixed}>  $conceptAccounts  `conceptoscontables_det` rows
     * @param  array{warehouse_location?: string|null, cadastral_code?: string}  $extra
     */
    public function addByConcept(iterable $conceptAccounts, string $costCenter, float $amount, string $thirdParty, string $detail, array $extra = []): void
    {
        foreach ($conceptAccounts as $account) {
            $isDebit = ($account['debito'] ?? '') === 'S';
            $this->add(ComprobanteLine::of(
                (string) ($account['cuenta'] ?? ''),
                $thirdParty,
                $costCenter,
                $detail,
                $isDebit ? $amount : 0.0,
                $isDebit ? 0.0 : $amount,
                $extra,
            ));
        }
    }

    /**
     * @return list<ComprobanteLine>
     */
    public function lines(): array
    {
        return $this->lines;
    }

    /**
     * Writes the voucher: created with its number, or replacing the stored
     * one. The header carries the sums of the lines as debit and credit and
     * a zero total, as the legacy helpers wrote it.
     *
     * @throws InvalidVoucherWrite
     */
    public function save(ComprobanteStore $store, WriteGuard $guard): ComprobanteGuardado
    {
        if ($this->replaces) {
            return $store->rewrite($this->key, $this->date, $this->concept, $this->lines, CabeceraTotals::DebitCredit, $guard);
        }

        return $store->create($this->key->type, $this->key->number, $this->date, $this->concept, $this->lines, CabeceraTotals::DebitCredit, $guard);
    }

    /**
     * Writes the voucher again from its document (a reflect page): written
     * as save() does, then annulled, header and lines, when the document is
     * annulled. The caller runs it inside a transaction, so a refusal of
     * either step leaves the stored voucher as it was.
     *
     * @throws InvalidVoucherWrite
     */
    public function reflect(ComprobanteStore $store, WriteGuard $guard, bool $isActive): ComprobanteGuardado
    {
        $stored = $this->save($store, $guard);
        if (! $isActive) {
            $store->annul($this->key, $guard);
        }

        return $stored;
    }
}
