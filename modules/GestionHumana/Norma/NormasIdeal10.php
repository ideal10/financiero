<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Norma;

use AMS\Content;
use AMS\ContentUnavailable;

/**
 * Las normas de nómina, que escribe Ideal 10 en el Admin de AMS, leídas por el
 * puente de AMS como la Ayuda. Solo entrega las activas. Lo que debe
 * devolver está en docs/es/gestion-humana/normas.md.
 */
final readonly class NormasIdeal10
{
    private const string RUTA = 'normas-nomina';

    public function __construct(private Content $content = new Content())
    {
    }

    /**
     * La que no se puede mostrar se salta y queda en el registro de errores.
     *
     * @return list<Cita> nunca vacía: sin ninguna, la copia de la entidad no se toca
     *
     * @throws ContentUnavailable
     */
    public function todas(): array
    {
        $datos = $this->content->get(self::RUTA)['data'] ?? [];

        $citas = [];
        foreach (array_filter(is_array($datos) ? $datos : [], is_array(...)) as $dato) {
            try {
                $cita = Cita::fromApi($dato);
                $citas[$cita->id] = $cita;
            } catch (InvalidCita $error) {
                error_log('Norma de nómina de AMS sin usar ('.json_encode($dato['id'] ?? null).'): '.$error->getMessage());
            }
        }
        if ($citas === []) {
            throw new ContentUnavailable('AMS returned no usable payroll norms.');
        }

        return array_values($citas);
    }
}
