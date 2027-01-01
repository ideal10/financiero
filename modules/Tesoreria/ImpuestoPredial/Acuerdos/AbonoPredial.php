<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Acuerdos;

use App\Money\Cents;
use DateTimeImmutable;
use InvalidArgumentException;
use Symfony\Component\Uid\Uuid;

/**
 * An agreement payment as the desk asks for it. What it settles, whose it is
 * and how much is owed are not asked to the screen: AcuerdoPredial knows.
 */
final readonly class AbonoPredial
{
    /** Longest `tesoabono.concepto`. */
    private const int CONCEPT_LENGTH = 300;

    /**
     * @param  string  $key  the UUID the screen carries: saving it twice is one payment
     * @param  int  $amount  in cents
     * @param  string|null  $bankAccount  the accounting account of the bank, null when it is cash
     * @param  string  $date  Y-m-d
     */
    private function __construct(
        public string $key,
        public int $agreement,
        public int $amount,
        public ?string $bankAccount,
        public string $concept,
        public string $date,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  clave, acuerdo, abono, recaudado ('banco' or 'caja'), cuenta, concepto and fecha
     *
     * @throws InvalidAbono
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $field): string => is_scalar($input[$field] ?? null) ? trim((string) $input[$field]) : '';

        if (preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/D', $text('clave')) !== 1) {
            throw new InvalidAbono('La pantalla perdió la clave del abono: recárguela.');
        }
        try {
            $amount = Cents::fromString($text('abono'));
        } catch (InvalidArgumentException) {
            $amount = 0;
        }
        if ($amount <= 0) {
            throw new InvalidAbono('El valor del abono debe ser mayor que cero.');
        }
        $isBank = $text('recaudado') === 'banco';
        if (! $isBank && $text('recaudado') !== 'caja') {
            throw new InvalidAbono('Elija si se recaudó en banco o en caja.');
        }
        if ($isBank && $text('cuenta') === '') {
            throw new InvalidAbono('Si el recaudo es por banco, debe seleccionar una cuenta bancaria.');
        }
        if ($text('concepto') === '') {
            throw new InvalidAbono('Escriba el concepto del abono.');
        }

        return new self(
            $text('clave'),
            (int) $text('acuerdo'),
            $amount,
            $isBank ? $text('cuenta') : null,
            self::concept($text('concepto')),
            self::date($text('fecha')),
        );
    }

    /** A key for a screen that is going to save one. */
    public static function newKey(): string
    {
        return Uuid::v4()->toRfc4122();
    }

    /**
     * @throws InvalidAbono
     */
    public static function date(string $date): string
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date ? $date : throw new InvalidAbono('La fecha no es válida.');
    }

    public static function concept(string $concept): string
    {
        return mb_substr(mb_ucfirst(trim($concept)), 0, self::CONCEPT_LENGTH);
    }
}
