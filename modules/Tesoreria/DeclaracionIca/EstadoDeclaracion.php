<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionIca;

/**
 * En qué va el pago de una declaración de ICA. Mira también sus recibos: hay
 * declaraciones pagadas que `tesoindustria.estado` dejó como pendientes.
 */
enum EstadoDeclaracion: string
{
    case Pendiente = 'pendiente';
    case Pagada = 'pagada';
    case SinValor = 'sin_valor';
    case Anulada = 'anulada';

    /**
     * El estado de `tesoindustria i`, con lo recibido en `p.recibido`. La
     * diferencia de menos de un peso es el redondeo de las cuotas.
     */
    public const string SQL = "CASE
        WHEN i.estado IN ('N', 'R') THEN 'anulada'
        WHEN i.estado = 'P' OR p.recibido + 1 >= i.valortotal THEN 'pagada'
        WHEN i.valortotal <= 0 THEN 'sin_valor'
        ELSE 'pendiente' END";

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Por pagar',
            self::Pagada => 'Pagada',
            self::SinValor => 'En cero',
            self::Anulada => 'Anulada',
        };
    }

    /**
     * @return array<string, string>  valor => nombre
     */
    public static function labels(): array
    {
        return array_column(array_map(static fn (self $status): array => [$status->value, $status->label()], self::cases()), 1, 0);
    }
}
