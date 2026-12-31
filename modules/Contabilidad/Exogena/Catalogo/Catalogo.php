<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Catalogo;

/**
 * The three lists the exogenous information is set up from. Its value is the
 * one in the URL.
 */
enum Catalogo: string
{
    case Formatos = 'formatos';
    case Conceptos = 'conceptos';
    case Columnas = 'columnas';

    public function table(): string
    {
        return match ($this) {
            self::Formatos => 'contexogenaformatos',
            self::Conceptos => 'contexogenaconceptos',
            self::Columnas => 'contexogenacolumnas',
        };
    }

    /** The screen's title, and the function's name in the audit report. */
    public function title(): string
    {
        return match ($this) {
            self::Formatos => 'Formatos de exógena',
            self::Conceptos => 'Conceptos de exógena',
            self::Columnas => 'Columnas calculadas de exógena',
        };
    }

    /** With its article, for the messages. */
    public function singular(): string
    {
        return match ($this) {
            self::Formatos => 'El formato',
            self::Conceptos => 'El concepto',
            self::Columnas => 'La columna',
        };
    }

    /** One of them, for the titles of Crear and Ver. */
    public function noun(): string
    {
        return match ($this) {
            self::Formatos => 'formato de exógena',
            self::Conceptos => 'concepto de exógena',
            self::Columnas => 'columna calculada de exógena',
        };
    }

    /**
     * @return list<string>
     */
    public static function slugs(): array
    {
        return array_column(self::cases(), 'value');
    }
}
