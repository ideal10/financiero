<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use App\Money\Cents;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Tesoreria\Parametros\AjustesRecibo;

/**
 * Cómo se pagó una liquidación en su recibo: cuánto entró, qué se hace con la
 * diferencia y en qué cuentas bancarias entró.
 *
 * - Mayor valor: lo que sobra va a un ingreso propio o queda como saldo a favor
 *   del contribuyente, que es un pasivo y no toca el presupuesto.
 * - Menor valor: la liquidación queda pagada. Lo que falta, hasta el tope de
 *   Parámetros Tesorería, va a la cuenta de ajuste, y al presupuesto solo pasa lo
 *   que entró.
 *
 * El recibo por lo liquidado y en una sola cuenta se contabiliza como siempre.
 *
 * Los valores van en centavos, para que las cuentas den exactas.
 */
final readonly class PagoRecibo
{
    public const string EXCESS = 'mayor';

    public const string SHORT = 'menor';

    private const string SETTINGS = 'en Parametrización › Parámetros Tesorería';

    /**
     * @param  string  $kind  EXCESS, SHORT o '' si entró lo liquidado
     * @param  int  $difference  siempre positiva
     * @param  string  $income  el ingreso del mayor valor; '' si queda como saldo a favor
     * @param  string  $account  la cuenta contable del menor valor o del saldo a favor
     * @param  list<CuentaRecaudo>  $accounts  solo si son varias; la primera es la principal
     */
    private function __construct(
        public string $kind,
        public int $received,
        public int $difference,
        public string $income,
        public string $account,
        public array $accounts,
    ) {
    }

    /**
     * El pago exacto de un documento, en una sola cuenta.
     *
     * @param  int  $total  en centavos
     */
    public static function exact(int $total): self
    {
        return new self('', $total, 0, '', '', []);
    }

    /**
     * @param  callable(string): string  $accountOf  la cuenta contable de un número de cuenta bancaria, '' si no existe
     *
     * @throws InvalidReciboCaja si los valores no cuadran o falta un parámetro
     */
    public static function of(ReciboCaja $receipt, float $total, AjustesRecibo $settings, callable $accountOf): self
    {
        $total = Cents::nearest($total);
        $received = $receipt->paymentKind === '' ? $total : Cents::nearest($receipt->received);
        $difference = abs($received - $total);
        $income = $account = '';
        if ($receipt->paymentKind === self::EXCESS) {
            if ($received <= $total) {
                throw new InvalidReciboCaja('En un mayor valor pagado, lo recibido debe ser más que el total de la liquidación ('.self::money($total).').');
            }
            if ($receipt->isExcessIncome) {
                $income = $settings->excessIncome !== '' ? $settings->excessIncome : throw new InvalidReciboCaja('Falta el ingreso del mayor valor pagado: elíjalo '.self::SETTINGS.'.');
            } else {
                $account = $settings->creditAccount !== '' ? $settings->creditAccount : throw new InvalidReciboCaja('Falta la cuenta de los saldos a favor: elíjala '.self::SETTINGS.'.');
            }
        } elseif ($receipt->paymentKind === self::SHORT) {
            if ($received <= 0 || $received >= $total) {
                throw new InvalidReciboCaja('En un menor valor pagado, lo recibido debe ser más que cero y menos que el total de la liquidación ('.self::money($total).').');
            }
            $account = $settings->shortAccount !== '' ? $settings->shortAccount : throw new InvalidReciboCaja('Falta la cuenta del menor valor pagado: elíjala '.self::SETTINGS.'.');
            if ($settings->shortLimit <= 0) {
                throw new InvalidReciboCaja('Falta el tope del menor valor pagado: escríbalo '.self::SETTINGS.'.');
            }
            $limit = Cents::nearest($settings->shortLimit);
            if ($difference > $limit) {
                throw new InvalidReciboCaja('Faltan '.self::money($difference).' y el tope del menor valor pagado es '.self::money($limit).'.');
            }
        }

        return new self($receipt->paymentKind, $received, $difference, $income, $account, self::accounts($receipt, $received, $accountOf));
    }

    /**
     * Reparte los débitos de la caja o el banco principal entre las cuentas en
     * que entró el dinero y la del menor valor, en ese orden: parte la línea que
     * no cabe completa y conserva su centro de costo y su detalle.
     *
     * Cada cuenta recibe lo suyo exacto, salvo las fracciones de centavo de sus
     * líneas. La última se lleva lo que quede: el
     * comprobante de algunos recibos de predial difiere en unos pesos de lo
     * liquidado, y siempre ha ido en la misma línea.
     *
     * Una línea puede traer fracciones de centavo (cuotas y porcentajes de
     * algunos ingresos): se reparte al centavo por lo que llevan acumulado las
     * líneas, y la fracción queda en su última parte, para que las partes sumen
     * la línea.
     *
     * @param  list<ComprobanteLine>  $lines
     * @return list<ComprobanteLine>
     *
     * @throws InvalidReciboCaja si los débitos no alcanzan para todas
     */
    public function distribute(array $lines, string $debitAccount): array
    {
        $targets = $this->accounts !== []
            ? array_map(static fn (CuentaRecaudo $account): array => [$account->account, self::share($account), ''], $this->accounts)
            : [[$debitAccount, $this->received, '']];
        if ($this->kind === self::SHORT) {
            $targets[] = [$this->account, $this->difference, 'Menor valor pagado: '];
        }
        $last = count($targets) - 1;
        if ($last === 0) {
            return $lines;
        }

        $result = [];
        $index = 0;
        $room = $targets[0][1];
        $rest = 0;
        $debited = 0.0;
        $put = static function (ComprobanteLine $line, int $target, string $debit, string $credit) use (&$result, $targets): void {
            [$account, , $prefix] = $targets[$target];
            $result[] = new ComprobanteLine($account, $line->thirdParty, $line->costCenter, $prefix.$line->detail, $debit, $credit, cheque: $line->cheque);
        };
        foreach ($lines as $line) {
            if ($line->account !== $debitAccount) {
                $result[] = $line;
            } elseif ((float) $line->debit <= 0) {
                $put($line, $last, '0', $line->credit);
                $rest -= Cents::nearest($line->credit);
            } else {
                $amount = Cents::nearest($debited + (float) $line->debit) - Cents::nearest($debited);
                $debited += (float) $line->debit;
                $taken = 0;
                while ($index < $last && $amount > $room) {
                    $put($line, $index, Cents::toString($room), '0');
                    $taken += $room;
                    $amount -= $room;
                    $room = $targets[++$index][1];
                }
                $put($line, $index, self::less($line->debit, $taken), '0');
                $room -= $amount;
                $rest += $index === $last ? $amount : 0;
                if ($index < $last && $room === 0) {
                    $room = $targets[++$index][1];
                }
            }
        }
        if ($rest <= 0) {
            throw new InvalidReciboCaja('El comprobante de esta liquidación no alcanza para repartir lo recibido: haga el recibo por lo liquidado y en una sola cuenta.');
        }

        return $result;
    }

    /** El valor menos unos centavos que caben en él, sin perder su fracción de centavo. */
    private static function less(string $amount, int $cents): string
    {
        if ($cents === 0) {
            return $amount;
        }
        [$pesos, $decimals] = explode('.', $amount.'.');
        $left = Cents::fromString($pesos.'.'.str_pad(substr($decimals, 0, 2), 2, '0')) - $cents;
        $fraction = rtrim(substr($decimals, 2), '0');

        return $fraction === '' ? Cents::toString($left) : sprintf('%d.%02d%s', intdiv($left, 100), $left % 100, $fraction);
    }

    /**
     * Lo que dice la auditoría, además de los datos de siempre.
     *
     * @return array<string, string>
     */
    public function auditFields(): array
    {
        $fields = match ($this->kind) {
            self::EXCESS => ['Valor recibido' => self::money($this->received), 'Mayor valor pagado' => self::money($this->difference), 'El mayor valor queda en' => $this->income !== '' ? "Ingreso {$this->income}" : "Saldo a favor, cuenta {$this->account}"],
            self::SHORT => ['Valor recibido' => self::money($this->received), 'Menor valor pagado' => self::money($this->difference), 'Cuenta del menor valor' => $this->account],
            default => [],
        };
        if ($this->accounts !== []) {
            $fields['Repartido en'] = implode('; ', array_map(static fn (CuentaRecaudo $account): string => "{$account->number} ({$account->account}) ".self::money(self::share($account)), $this->accounts));
        }

        return $fields;
    }

    /**
     * @param  callable(string): string  $accountOf
     * @return list<CuentaRecaudo>
     */
    private static function accounts(ReciboCaja $receipt, int $received, callable $accountOf): array
    {
        if ($receipt->mode !== ReciboCaja::BANK || count($receipt->bankAccounts) < 2) {
            return [];
        }
        if ($receipt->bankAccounts[0]->number !== $receipt->bankAccountNumber) {
            throw new InvalidReciboCaja('La cuenta principal del recibo debe ser la primera de la lista; recargue la pantalla.');
        }
        $accounts = [];
        foreach ($receipt->bankAccounts as $bank) {
            if (trim($bank->number) === '') {
                throw new InvalidReciboCaja('Elija todas las cuentas bancarias en que entró el dinero.');
            }
            $account = $accountOf($bank->number);
            if ($account === '') {
                throw new InvalidReciboCaja("La cuenta bancaria {$bank->number} no existe o está inactiva.");
            }
            if (isset($accounts[$account])) {
                throw new InvalidReciboCaja("La cuenta bancaria {$bank->number} está repetida.");
            }
            if (self::share($bank) <= 0) {
                throw new InvalidReciboCaja("Escriba cuánto entró a la cuenta {$bank->number}; lo de todas debe sumar ".self::money($received).'.');
            }
            $accounts[$account] = new CuentaRecaudo($bank->number, self::share($bank) / 100, $account);
        }
        $sum = Cents::sum(array_map(self::share(...), $accounts));
        if ($sum !== $received) {
            throw new InvalidReciboCaja('Las cuentas bancarias suman '.self::money($sum).' y se recibieron '.self::money($received).'.');
        }

        return array_values($accounts);
    }

    /** Lo que entró en la cuenta, en centavos. */
    private static function share(CuentaRecaudo $account): int
    {
        return Cents::nearest($account->value);
    }

    private static function money(int $cents): string
    {
        return '$'.number_format($cents / 100, 2);
    }
}
