<?php

declare(strict_types=1);

namespace Modules\Contabilidad\BalancePrueba;

/**
 * An amount of the trial balance as the legacy screen held it: missing
 * (never read for the account), read as is from the database, or computed
 * in PHP. The legacy screen wrote computed amounts to its temporary table
 * with PHP's default precision (14 significant digits) and amounts read
 * from the database exactly; stored() gives back what it read from there.
 */
final readonly class Amount
{
    private const int LEGACY_PRECISION = 14;

    private function __construct(
        private ?float $amount,
        private bool $exact,
    ) {
    }

    public static function missing(): self
    {
        return new self(null, true);
    }

    public static function read(float $amount): self
    {
        return new self($amount, true);
    }

    public static function computed(float $amount): self
    {
        return new self($amount, false);
    }

    public function isMissing(): bool
    {
        return $this->amount === null;
    }

    public function value(): float
    {
        return $this->amount ?? 0.0;
    }

    /**
     * Adds $amount: taken as read when this one is zero and $summed is
     * false (the legacy screen assigned it), computed otherwise.
     */
    public function add(float $amount, bool $summed): self
    {
        return $summed ? self::computed($this->value() + $amount) : self::read($amount);
    }

    /**
     * The amount as the legacy temporary table kept it.
     */
    public function stored(): float
    {
        return $this->exact ? $this->value() : (float) sprintf('%.'.self::LEGACY_PRECISION.'G', $this->value());
    }
}
