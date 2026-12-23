<?php

declare(strict_types=1);

namespace Modules\Planeacion\SolicitudProyecto;

/**
 * El estado de una solicitud como se muestra. La base guarda S, A o N; vencida
 * es una pendiente cuyo plazo ya pasó, y no se guarda.
 */
enum EstadoSolicitud: string
{
    case Pendiente = 'S';
    case Vencida = 'V';
    case Certificada = 'A';
    case Anulada = 'N';

    /**
     * @param  string  $guardado  el de la base
     * @param  string  $hoy  Y-m-d
     */
    public static function de(string $guardado, string $vencimiento, string $hoy): self
    {
        $estado = self::from($guardado);

        return $estado === self::Pendiente && $vencimiento < $hoy ? self::Vencida : $estado;
    }

    public function nombre(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente de certificar',
            self::Vencida => 'Vencida',
            self::Certificada => 'Certificada',
            self::Anulada => 'Anulada',
        };
    }

    /**
     * @return array<string, string>  valor => nombre
     */
    public static function nombres(): array
    {
        return array_column(array_map(static fn (self $estado): array => [$estado->value, $estado->nombre()], self::cases()), 1, 0);
    }
}
