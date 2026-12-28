<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionRetenciones;

/**
 * Los tres informes de la pantalla. El valor es el final de su dirección.
 */
enum TipoInforme: string
{
    case Documento = 'por-documento';
    case Banco = 'por-banco';
    case Pagos = 'pagos';

    /** El nombre corto, para escogerlo. */
    public function label(): string
    {
        return match ($this) {
            self::Documento => 'Por documento',
            self::Banco => 'Por banco',
            self::Pagos => 'Pagos realizados',
        };
    }

    /** El título del PDF y del Excel. */
    public function title(): string
    {
        return match ($this) {
            self::Documento => 'Declaración de retenciones por documento',
            self::Banco => 'Declaración de retenciones por banco',
            self::Pagos => 'Pagos de retenciones e ingresos para terceros',
        };
    }

    /**
     * @return array<string, string>  valor => nombre corto
     */
    public static function options(): array
    {
        return array_column(array_map(static fn (self $type): array => [$type->value, $type->label()], self::cases()), 1, 0);
    }
}
