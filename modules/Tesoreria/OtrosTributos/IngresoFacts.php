<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos;

/**
 * What the check needs to know about one income code: its header, the lines
 * the processes post with (the latest vigencia's) and what the catalogs say
 * about them. Built by IngresoParametrizacionCheck.
 */
final readonly class IngresoFacts
{
    /**
     * @param  list<IngresoLinea>  $lines
     * @param  array<string, array<string, true>>  $conceptMarks  by concept, the AccountMark values it has an active account for
     * @param  array<string, true>  $enabledAccounts  selected income accounts
     * @param  array<string, true>  $classifiedAccounts  accounts programmed with a classifier
     */
    public function __construct(
        public string $code,
        public string $name,
        public ?int $thirdParty,
        public ?int $affectsBudget,
        public array $lines,
        public bool $hasSources,
        public array $conceptMarks,
        public array $enabledAccounts,
        public array $classifiedAccounts,
    ) {
    }

    /**
     * Own income (not for third parties) that affects the budget: the only
     * one the parameter screen saves budget accounts for.
     */
    public function isBudgetary(): bool
    {
        return $this->thirdParty === 2 && $this->affectsBudget === 2;
    }
}
