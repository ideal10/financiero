<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Norma;

use App\Ideal10\Ideal10Api;
use App\Ideal10\Ideal10ApiUnavailable;

/**
 * Las normas de nómina, que escribe Ideal 10 en el panel de ideal-10.com, leídas
 * de la API de ese sitio como la Ayuda. Solo entrega las activas. Lo que debe
 * devolver está en docs/es/gestion-humana/normas.md.
 */
final readonly class NormasIdeal10
{
    private const string RUTA = 'normas-nomina';

    public function __construct(private Ideal10Api $api)
    {
    }

    /**
     * La que no se puede mostrar se salta y queda en el registro de errores.
     *
     * @return list<Cita> nunca vacía: sin ninguna, la copia de la entidad no se toca
     *
     * @throws Ideal10ApiUnavailable
     */
    public function todas(): array
    {
        $datos = $this->api->get(self::RUTA)['data'] ?? [];

        $citas = [];
        foreach (array_filter(is_array($datos) ? $datos : [], is_array(...)) as $dato) {
            try {
                $cita = Cita::fromApi($dato);
                $citas[$cita->id] = $cita;
            } catch (InvalidCita $error) {
                error_log('Norma de nómina de ideal-10.com sin usar ('.json_encode($dato['id'] ?? null).'): '.$error->getMessage());
            }
        }
        if ($citas === []) {
            throw new Ideal10ApiUnavailable('ideal-10.com returned no usable payroll norms.');
        }

        return array_values($citas);
    }
}
