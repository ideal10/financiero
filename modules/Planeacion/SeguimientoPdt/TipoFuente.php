<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

/** De dónde viene la plata de una fuente, por su código CUIPO. */
enum TipoFuente: string
{
    case LibreDestinacion = 'L';
    case DestinacionEspecifica = 'E';
    case Sgp = 'S';
    case Capital = 'C';
    case Balance = 'B';
    case Otra = 'O';

    public static function de(string $fuente): self
    {
        $empieza = static fn (string ...$prefijos): bool => array_any($prefijos, static fn (string $prefijo): bool => str_starts_with(trim($fuente).'.', $prefijo));

        return match (true) {
            $empieza('1.2.1.') => self::LibreDestinacion,
            $empieza('1.2.2.', '1.2.3.') => self::DestinacionEspecifica,
            $empieza('1.2.4.') => self::Sgp,
            $empieza('1.3.3.') => self::Balance,
            $empieza('1.3.') => self::Capital,
            default => self::Otra,
        };
    }

    public function nombre(): string
    {
        return match ($this) {
            self::LibreDestinacion => 'Ingresos corrientes de libre destinación',
            self::DestinacionEspecifica => 'Ingresos corrientes de destinación específica',
            self::Sgp => 'Sistema General de Participaciones',
            self::Capital => 'Recursos de capital',
            self::Balance => 'Recursos del balance',
            self::Otra => 'Otras fuentes',
        };
    }

    /**
     * @return array<string, string>  valor => nombre
     */
    public static function nombres(): array
    {
        return array_column(array_map(static fn (self $tipo): array => [$tipo->value, $tipo->nombre()], self::cases()), 1, 0);
    }
}
