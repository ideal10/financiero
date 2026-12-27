<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use App\Audit\AuditDetail;
use Modules\Tesoreria\RetencionPago\Reparto;

/**
 * Lo que un egreso paga de una obligación: todo su saldo o una parte de cada
 * rubro, con las retenciones que le corresponden a esa parte.
 *
 * Cada retención se reparte entre los rubros como en la obligación (Reparto) y,
 * dentro del rubro, según lo pagado hasta ahora, en pesos. El egreso que termina
 * de pagar un rubro lleva lo que falte: los pagos suman exactamente la
 * obligación y sus cuentas por pagar quedan en cero.
 */
final readonly class PagoOrden
{
    public const string NO_BALANCE = 'La obligación no tiene saldo por pagar.';

    public const string NOTHING_TO_PAY = 'Escriba cuánto va a pagar de al menos un rubro.';

    /** Menos de un centavo es ruido de los valores guardados como decimales binarios. */
    private const float TOLERANCE = 0.004;

    /**
     * @param  list<PagoRubro>  $lines  uno por rubro de la obligación, también los que no se pagan
     */
    private function __construct(public array $lines)
    {
    }

    /**
     * @param  array<int, float>|null  $requested  id de la línea => lo que se paga; null paga todo el saldo
     *
     * @throws InvalidEgreso si no hay saldo o lo pedido no se puede pagar
     */
    public static function of(OrdenPorPagar $order, PagosAnteriores $previous, ?array $requested = null): self
    {
        $values = array_map(static fn (OrdenPorPagarLinea $line): float => $line->value, $order->lines);
        $shares = array_map(static fn (RetencionOrden $withholding): array => Reparto::of($withholding->value, $values), $order->withholdings);
        if (array_diff(array_keys($requested ?? []), array_map(static fn (OrdenPorPagarLinea $line): int => $line->id, $order->lines)) !== []) {
            throw new InvalidEgreso("Un rubro que va a pagar no es de la obligación {$order->number}.");
        }

        $lines = [];
        foreach ($order->lines as $index => $line) {
            $paid = $previous->grossOf($line);
            $balance = round(max(0.0, $line->value - $paid), 2);
            $gross = $requested === null ? $balance : round($requested[$line->id] ?? 0.0, 2);
            if ($gross < 0) {
                throw new InvalidEgreso("El valor del rubro {$line->account} no puede ser negativo.");
            }
            if ($gross > $balance + self::TOLERANCE) {
                throw new InvalidEgreso("Del rubro {$line->account} solo quedan $".AuditDetail::amount($balance).' por pagar.');
            }
            $withheld = [];
            foreach ($order->withholdings as $position => $withholding) {
                $withheld[$withholding->id] = self::withheldNow($shares[$position][$index], $previous->withheldOf($line, $withholding), $line->value, $paid, $gross);
            }
            $lines[] = new PagoRubro($line, $paid, $gross, $withheld);
        }

        $payment = new self($lines);
        if ($payment->balance() <= self::TOLERANCE) {
            throw new InvalidEgreso(self::NO_BALANCE);
        }
        if ($payment->gross() <= 0) {
            throw new InvalidEgreso(self::NOTHING_TO_PAY);
        }
        foreach ($lines as $paidLine) {
            if ($paidLine->net() < 0) {
                throw new InvalidEgreso("Lo que paga del rubro {$paidLine->line->account} no alcanza para sus retenciones ($".AuditDetail::amount($paidLine->withheldTotal()).').');
            }
        }

        return $payment;
    }

    /** Lo que se podía pagar antes de este egreso, sin descontar retenciones. */
    public function balance(): float
    {
        return $this->sum(static fn (PagoRubro $line): float => $line->balance());
    }

    public function gross(): float
    {
        return $this->sum(static fn (PagoRubro $line): float => $line->gross);
    }

    public function withheld(): float
    {
        return $this->sum(static fn (PagoRubro $line): float => $line->withheldTotal());
    }

    public function net(): float
    {
        return $this->sum(static fn (PagoRubro $line): float => $line->net());
    }

    public function withheldOf(RetencionOrden $withholding): float
    {
        return $this->sum(static fn (PagoRubro $line): float => $line->withheld[$withholding->id] ?? 0.0);
    }

    /** Si con este egreso la obligación queda pagada. */
    public function isLast(): bool
    {
        return $this->remaining() <= self::TOLERANCE;
    }

    /** Lo que queda por pagar después de este egreso. */
    public function remaining(): float
    {
        return round($this->balance() - $this->gross(), 2);
    }

    /**
     * Lo que este pago retiene: con lo pagado hasta ahora, la parte que debía
     * llevar el rubro menos lo que ya le retuvieron.
     */
    private static function withheldNow(float $share, float $before, float $value, float $paid, float $gross): float
    {
        if ($gross <= 0) {
            return 0.0;
        }
        $reached = round($paid + $gross, 2);
        $target = $reached >= $value - self::TOLERANCE ? $share : round($share * $reached / $value);

        return round(max(0.0, min($share, $target) - $before), 2);
    }

    /**
     * @param  callable(PagoRubro): float  $value
     */
    private function sum(callable $value): float
    {
        return round(array_sum(array_map($value, $this->lines)), 2);
    }
}
