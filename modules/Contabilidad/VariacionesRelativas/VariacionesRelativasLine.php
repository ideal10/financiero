<?php

declare(strict_types=1);

namespace Modules\Contabilidad\VariacionesRelativas;

/**
 * One account of the Variaciones relativas report: its closing balance at
 * the end of the period in the previous and in the chosen fiscal year, the
 * difference ("variación relativa") and that difference over the previous
 * balance ("variación porcentual", null when the previous balance is zero:
 * the legacy screen divided by zero).
 */
final readonly class VariacionesRelativasLine
{
    public float $relativeVariation;

    public ?float $percentVariation;

    public function __construct(
        public string $account,
        public string $name,
        public float $previousBalance,
        public float $currentBalance,
        public bool $isDetail,
        public bool $hasNote = false,
    ) {
        $this->relativeVariation = $currentBalance - $previousBalance;
        $percent = $previousBalance == 0 ? null : ($currentBalance - $previousBalance) / $previousBalance * 100;
        /* The legacy screen got a plain zero (it subtracted the amounts as read, integers when whole), never -0. */
        $this->percentVariation = $percent == 0 ? ($percent === null ? null : 0.0) : $percent;
    }

    /**
     * The legacy screen painted the row green when the percentage was zero.
     */
    public function isUnchanged(): bool
    {
        return $this->percentVariation !== null && abs($this->percentVariation) == 0;
    }

    /**
     * The balance the legacy notes window stored with a note: the absolute
     * variation as the page printed it into the link (14 significant
     * digits), rounded to cents.
     */
    public function noteBalance(): float
    {
        return round((float) sprintf('%.14G', abs($this->relativeVariation)), 2);
    }

    /**
     * @return array{account: string, name: string, previous_balance: float, current_balance: float, relative_variation: float, percent_variation: float|null, detail: bool, unchanged: bool, has_note: bool, note_balance: float, previous_balance_formato: string, current_balance_formato: string, relative_variation_formato: string, percent_variation_formato: string}
     */
    public function toArray(): array
    {
        return [
            'account' => $this->account,
            'name' => $this->name,
            'previous_balance' => $this->previousBalance,
            'current_balance' => $this->currentBalance,
            'relative_variation' => $this->relativeVariation,
            'percent_variation' => $this->percentVariation,
            'detail' => $this->isDetail,
            'unchanged' => $this->isUnchanged(),
            'has_note' => $this->hasNote,
            'note_balance' => $this->noteBalance(),
            'previous_balance_formato' => number_format($this->previousBalance, 2),
            'current_balance_formato' => number_format($this->currentBalance, 2),
            'relative_variation_formato' => number_format($this->relativeVariation, 2),
            'percent_variation_formato' => $this->percentVariation === null ? '' : number_format($this->percentVariation, 2).' %',
        ];
    }
}
