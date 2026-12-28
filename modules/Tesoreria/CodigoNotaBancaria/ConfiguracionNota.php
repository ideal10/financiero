<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CodigoNotaBancaria;

/**
 * Con qué se contabiliza y se lleva al presupuesto un código desde un año:
 * una fila de `tesogastosbancarios_det`. Rige hasta que haya otra de un año
 * posterior (NotaBancariaCatalog::settings()).
 */
final readonly class ConfiguracionNota
{
    /**
     * @param  string  $year  desde qué año rige
     * @param  string  $concept  concepto contable GB
     * @param  string  $account  cuenta del rubro de ingresos, '' si no afecta el presupuesto
     */
    public function __construct(
        public string $year,
        public string $concept,
        public string $account = '',
        public string $source = '',
        public string $classifierAccount = '',
    ) {
    }

    public static function fromRow(object $row): self
    {
        $source = trim((string) $row->fuente);

        return new self(
            (string) $row->vigencia,
            trim((string) $row->concepto),
            trim((string) $row->cuentapres),
            $source === '0' ? '' : $source,
            trim((string) $row->cuenta_clasificadora),
        );
    }

    /**
     * Si contabiliza y afecta el presupuesto igual, sin mirar desde cuándo.
     */
    public function sameAs(?self $other): bool
    {
        return $other !== null
            && [$this->concept, $this->account, $this->source, $this->classifierAccount] === [$other->concept, $other->account, $other->source, $other->classifierAccount];
    }
}
