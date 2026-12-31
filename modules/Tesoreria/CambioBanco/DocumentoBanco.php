<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use Modules\Tesoreria\Egreso\FormaPago;

/**
 * Un documento con la cuenta en la que está hoy, su comprobante y los cambios
 * que ya tuvo.
 */
final readonly class DocumentoBanco
{
    /** Cuántas veces se le puede cambiar el banco a un documento. */
    public const int MAX_CHANGES = 3;

    public const string UNCHANGED = 'sin';

    public const string CHANGED = 'cambiado';

    public const string EXHAUSTED = 'tope';

    public const string INACTIVE = 'inactivo';

    public const array STATUSES = [
        self::UNCHANGED => 'Sin cambios',
        self::CHANGED => 'Cambiados',
        self::EXHAUSTED => 'Sin más cambios',
        self::INACTIVE => 'Anulados',
    ];

    /**
     * @param  string  $state  `estado` como está guardado
     * @param  string  $account  la cuenta contable de donde se mueve: la del documento o, si el comprobante quedó en otra, la del comprobante
     * @param  string  $storedAccount  la cuenta contable que dice el documento
     * @param  string  $accountNumber  el número de $account en el banco
     * @param  bool  $hasVoucher  si tiene un comprobante contable activo
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float, moves: bool}>  $entries  moves: la línea está en $account
     * @param  string  $reconciledUntil  Y-m-d hasta donde está conciliado en $account, o ''
     * @param  list<CambioRegistrado>  $changes  del primero al último
     * @param  bool  $hasSeveralAccounts  si es un recibo de caja que entró en varias cuentas
     */
    public function __construct(
        public TipoDocumento $type,
        public int $number,
        public string $date,
        public string $state,
        public float $value,
        public string $concept,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $related,
        public bool $isWithoutFunds,
        public string $method,
        public string $reference,
        public string $account,
        public string $storedAccount,
        public string $accountNumber,
        public string $bankName,
        public bool $hasVoucher,
        public array $entries,
        public bool $isReconciliationClosed,
        public string $reconciledUntil,
        public array $changes,
        public bool $hasSeveralAccounts = false,
    ) {
    }

    /** Uno de STATUSES. */
    public function status(): string
    {
        return match (true) {
            $this->state !== 'S' => self::INACTIVE,
            count($this->changes) >= self::MAX_CHANGES => self::EXHAUSTED,
            $this->changes !== [] => self::CHANGED,
            default => self::UNCHANGED,
        };
    }

    public static function statusLabel(string $status, int $changes, string $state = 'N'): string
    {
        if ($status === self::INACTIVE) {
            return match ($state) {
                'R' => 'Reversado',
                'I' => 'Identificado',
                default => 'Anulado',
            };
        }

        return $changes === 0 ? 'Sin cambios' : $changes.' de '.self::MAX_CHANGES.' cambios';
    }

    public function remainingChanges(): int
    {
        return max(0, self::MAX_CHANGES - count($this->changes));
    }

    /**
     * Lo que está en la cuenta: lo que sacaría de la nueva un pago, o lo que
     * dejaría de tener la actual al mover un recaudo.
     */
    public function amount(): float
    {
        $debit = 0.0;
        foreach ($this->entries as $entry) {
            $debit += $entry['moves'] ? $entry['debit'] - $entry['credit'] : 0.0;
        }

        return round($this->type->ficha()->isPayment ? -$debit : $debit, 2);
    }

    /**
     * Por qué no se le puede cambiar el banco, o vacío. El periodo cerrado lo
     * revisa CambioBancoRecorder, que sabe quién es el usuario.
     */
    public function lockReason(): string
    {
        $movesLines = array_filter($this->entries, static fn (array $entry): bool => $entry['moves']) !== [];
        $needsVoucher = $this->type->ficha()->needsVoucher;

        return match (true) {
            $this->state !== 'S' => match ($this->state) {
                'R' => 'está reversado',
                'I' => 'ya se identificó',
                default => 'está anulado',
            },
            $this->hasSeveralAccounts => 'se recaudó en varias cuentas bancarias: si alguna está mal, anúlelo y hágalo de nuevo',
            $this->remainingChanges() === 0 => 'ya se le cambió el banco '.self::MAX_CHANGES.' veces, el máximo permitido',
            $this->isWithoutFunds => 'es sin situación de fondos: no pasó por una cuenta bancaria',
            $needsVoucher && ! $this->hasVoucher => 'no tiene un comprobante contable activo',
            $this->account === '' => 'no tiene una cuenta bancaria registrada',
            ($needsVoucher || $this->hasVoucher && $this->hasBankEntries()) && ! $movesLines => "su comprobante contable no tiene líneas en la cuenta {$this->account}",
            $this->isReconciliationClosed => 'está en una conciliación bancaria cerrada',
            $this->reconciledUntil !== '' => "está marcado en la conciliación de la cuenta {$this->account} hasta el ".implode('/', array_reverse(explode('-', $this->reconciledUntil))).': quite primero esa marca',
            default => '',
        };
    }

    /**
     * Cambia si cambian el banco, la forma de pago o la referencia: lo que el
     * usuario tenía en pantalla ya no sirve.
     */
    public function version(): string
    {
        return md5(implode('|', [$this->state, $this->storedAccount, $this->account, $this->method, $this->reference, count($this->changes)]));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $status = $this->status();

        return [
            'number' => $this->number,
            'date' => $this->date,
            'status' => $status,
            'status_label' => self::statusLabel($status, count($this->changes), $this->state),
            'value' => $this->value,
            'amount' => $this->amount(),
            'concept' => $this->concept,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'related' => $this->related,
            'method' => $this->method,
            'method_label' => $this->method === '' ? '' : FormaPago::label($this->method, ''),
            'reference' => $this->reference,
            'account' => $this->account,
            'stored_account' => $this->storedAccount,
            'account_number' => $this->accountNumber,
            'bank_name' => $this->bankName,
            'accounting_entries' => $this->entries,
            'changes' => array_map(static fn (CambioRegistrado $change): array => $change->toArray(), $this->changes),
            'remaining' => $this->remainingChanges(),
            'version' => $this->version(),
        ];
    }

    /** Si el comprobante toca alguna cuenta de efectivo o bancos (11…). */
    private function hasBankEntries(): bool
    {
        return array_filter($this->entries, static fn (array $entry): bool => str_starts_with($entry['account'], '11')) !== [];
    }
}
