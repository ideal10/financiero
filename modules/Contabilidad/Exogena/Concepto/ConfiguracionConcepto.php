<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Concepto;

/**
 * The accounts a concept of a format is reported from.
 */
final readonly class ConfiguracionConcepto
{
    /** @var list<string> */
    public const array AUDIT_COLUMNS = ['Cuenta', 'Nombre', 'Toma'];

    /**
     * @param  string|null  $name  the concept's in the catalog; null when it is no longer there
     * @param  list<CuentaConcepto>  $accounts
     */
    public function __construct(
        public int $id,
        public string $format,
        public string $code,
        public ?string $name,
        public string $date,
        public bool $isActive,
        public array $accounts,
    ) {
    }

    /**
     * @return array<string, string>
     */
    public function auditHeader(): array
    {
        return ['Formato' => $this->format, 'Concepto' => $this->code, 'Estado' => $this->isActive ? 'Activo' : 'Inactivo'];
    }

    /**
     * @return list<list<string>>
     */
    public function auditRows(): array
    {
        return array_map(static fn (CuentaConcepto $account): array => $account->auditRow(), $this->accounts);
    }
}
