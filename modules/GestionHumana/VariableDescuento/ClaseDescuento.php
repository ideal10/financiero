<?php

declare(strict_types=1);

namespace Modules\GestionHumana\VariableDescuento;

/** De qué es un descuento a favor de un tercero: de eso depende su límite. */
enum ClaseDescuento: string
{
    case SinDefinir = '';
    case Libranza = 'L';
    case Embargo = 'E';
    case Otro = 'O';

    public function nombre(): string
    {
        return match ($this) {
            self::SinDefinir => 'Sin definir',
            self::Libranza => 'Libranza',
            self::Embargo => 'Embargo',
            self::Otro => 'Otro',
        };
    }
}
