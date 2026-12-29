<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Formato;

/**
 * The formats built from the Treasury documents and saved, each in its own
 * pair of tables. The value is the URL slug.
 */
enum FormatoExogena: string
{
    case F1001 = 'formato-1001';
    case F1001Y2276 = 'formato-1001-2276';
    case F1009 = 'formato-1009';
    case F2276 = 'formato-2276';

    /**
     * @return list<string>
     */
    public static function slugs(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function number(): string
    {
        return match ($this) {
            self::F1001 => '1001',
            self::F1001Y2276 => '10012276',
            self::F1009 => '1009',
            self::F2276 => '2276',
        };
    }

    public function title(): string
    {
        return match ($this) {
            self::F1001 => 'Formato 1001',
            self::F1001Y2276 => 'Formato 1001 (parafiscales y seguridad social)',
            self::F1009 => 'Formato 1009',
            self::F2276 => 'Formato 2276',
        };
    }

    public function headerTable(): string
    {
        return match ($this) {
            self::F1001 => 'exogena_cab',
            self::F1001Y2276 => 'exogena_cab_1001_2276',
            self::F1009 => 'exogena_cab_1009',
            self::F2276 => 'exogena_cab_2276',
        };
    }

    public function detailTable(): string
    {
        return str_replace('_cab', '_det', $this->headerTable());
    }

    /** The column that keeps the kind of document; one table spells it differently. */
    public function sourceColumn(): string
    {
        return $this === self::F1001Y2276 ? 'tipoegreso' : 'tipoegre';
    }

    /** Only the 2276 table keeps the payroll type of each line. */
    public function hasPayrollType(): bool
    {
        return $this === self::F2276;
    }
}
