<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Parametrizacion;

/**
 * El grupo en que Buscar pone cada ingreso o retención: uno solo. Un inactivo
 * no cuenta como error, porque ningún proceso lo usa.
 */
enum Situacion: string
{
    case Error = 'error';
    case Aviso = 'aviso';
    case Completa = 'completa';
    case Inactiva = 'inactiva';

    /**
     * @param  list<Anomalia>  $anomalias
     */
    public static function de(bool $isActive, array $anomalias): self
    {
        if (! $isActive) {
            return self::Inactiva;
        }
        foreach ($anomalias as $anomalia) {
            if ($anomalia->isError) {
                return self::Error;
            }
        }

        return $anomalias === [] ? self::Completa : self::Aviso;
    }

    public function label(): string
    {
        return match ($this) {
            self::Error => 'Con error',
            self::Aviso => 'Por revisar',
            self::Completa => 'Completa',
            self::Inactiva => 'Inactiva',
        };
    }
}
