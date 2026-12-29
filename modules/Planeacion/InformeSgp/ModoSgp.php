<?php

declare(strict_types=1);

namespace Modules\Planeacion\InformeSgp;

/** Cómo se muestra el reporte, en pantalla, PDF y Excel. */
enum ModoSgp: string
{
    /** Los recursos agrupados por proyecto, con su clasificación en el encabezado. */
    case Resumido = 'resumido';

    /** Un recurso por fila, con toda su clasificación en columnas. */
    case Detallado = 'detallado';

    /** Las fuentes de cada participación, con lo que entró y lo que se gastó. */
    case PorFuente = 'fuentes';

    /** Resumido si no viene uno válido. */
    public static function desde(mixed $modo): self
    {
        return self::tryFrom(is_string($modo) ? $modo : '') ?? self::Resumido;
    }

    public function nombre(): string
    {
        return match ($this) {
            self::Resumido => 'Resumido',
            self::Detallado => 'Detallado',
            self::PorFuente => 'Por fuente',
        };
    }

    /**
     * @return array<string, string>  valor => nombre
     */
    public static function nombres(): array
    {
        return array_column(array_map(static fn (self $modo): array => [$modo->value, $modo->nombre()], self::cases()), 1, 0);
    }
}
