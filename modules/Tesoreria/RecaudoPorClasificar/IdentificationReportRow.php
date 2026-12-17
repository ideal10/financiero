<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

/**
 * A collection of the Reporte de recaudos por clasificar, with the status
 * text the legacy report printed: "POR IDENTIFICAR" for a collection in
 * status S and "IDENTIFICADO: <id>" for any other, where the id is the first
 * identification found for the collection, whatever its own status (it may
 * be annulled, or missing, which leaves the id blank).
 */
final readonly class IdentificationReportRow
{
    public const string PENDING_TEXT = 'POR IDENTIFICAR';

    public const string IDENTIFIED_TEXT = 'IDENTIFICADO';

    /**
     * @param  string  $identification  the first `tesoidentificar` id of the collection; null when the collection is pending or has none
     */
    public function __construct(
        public string $number,
        public string $concept,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $bankAccount,
        public string $date,
        public float $value,
        public string $status,
        public ?string $identification,
    ) {
    }

    public function isPending(): bool
    {
        return $this->status === IdentificationReportFilters::PENDING;
    }

    /**
     * "<document> - <name>", with the dash even when the third party has no name, as the legacy report printed it.
     */
    public function thirdPartyLabel(): string
    {
        return $this->thirdParty.' - '.$this->thirdPartyName;
    }

    public function statusText(): string
    {
        return $this->isPending() ? self::PENDING_TEXT : self::IDENTIFIED_TEXT.': '.($this->identification ?? '');
    }

    /**
     * @return array{number: string, concept: string, third_party: string, bank_account: string, date: string, value: float, status: string, status_text: string, is_pending: bool, identification: ?string}
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'concept' => $this->concept,
            'third_party' => $this->thirdPartyLabel(),
            'bank_account' => $this->bankAccount,
            'date' => $this->date,
            'value' => $this->value,
            'status' => $this->status,
            'status_text' => $this->statusText(),
            'is_pending' => $this->isPending(),
            'identification' => $this->identification,
        ];
    }
}
