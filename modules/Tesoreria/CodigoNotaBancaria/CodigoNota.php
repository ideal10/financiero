<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CodigoNotaBancaria;

/**
 * Un código de nota bancaria (`tesogastosbancarios`) con la configuración que
 * rige en el año que se consulta.
 */
final readonly class CodigoNota
{
    /**
     * @param  ConfiguracionNota|null  $settings  null si nunca se configuró
     */
    public function __construct(
        public string $code,
        public string $name,
        public TipoCodigo $type,
        public bool $isActive,
        public ?ConfiguracionNota $settings,
    ) {
    }

    /**
     * @param  object  $row  fila de `tesogastosbancarios`
     * @param  object|null  $settings  fila de `tesogastosbancarios_det`
     */
    public static function fromRow(object $row, ?object $settings): self
    {
        return new self(
            (string) $row->codigo,
            trim((string) $row->nombre),
            TipoCodigo::de((string) $row->tipo),
            (string) $row->estado === 'S',
            $settings === null ? null : ConfiguracionNota::fromRow($settings),
        );
    }

    /**
     * @return array<string, string>  etiqueta => valor, para la auditoría
     */
    public function auditHeader(): array
    {
        return [
            'Nombre' => $this->name,
            'Tipo' => $this->type->name,
            'Estado' => $this->isActive ? 'Activo' : 'Inactivo',
            'Rige desde' => $this->settings->year ?? '',
            'Concepto contable' => $this->settings->concept ?? '',
            'Cuenta presupuestal' => $this->settings->account ?? '',
            'Fuente' => $this->settings->source ?? '',
            'Cuenta clasificadora' => $this->settings->classifierAccount ?? '',
        ];
    }
}
