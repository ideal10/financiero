<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

/**
 * Los datos de la pestaña de gráficas, todos de los registros que cumplen los
 * filtros: cuándo hay actividad, dónde, de quién y qué se hizo.
 */
final readonly class GraficasAuditoria
{
    /** Con más barras los nombres no se leen: la gráfica dice cuántos hay en total. */
    public const int TOP = 10;

    public function __construct(private AuditoriaRepository $repository)
    {
    }

    /**
     * `mapa` trae las dos vistas de la actividad, por horario y por fecha, para
     * cambiar entre ellas sin otra solicitud; `fechas` va null si no hay acciones. `desglose` son los módulos, o las funciones del módulo elegido; `acciones`,
     * las acciones. Va null la que solo repetiría lo que ya dice un filtro.
     *
     * @return array{
     *     mapa: array{horas: list<list<int>>, fechas: array{desde: string, hasta: string, dias: array<string, array{total: int, acciones: array<string, int>}>}|null},
     *     tiempo: array{agrupacion: string, puntos: list<array{etiqueta: string, total: int}>},
     *     desglose: array{tipo: string, cuantos: int, barras: list<array{nombre: string, total: int}>}|null,
     *     acciones: array{cuantos: int, barras: list<array{nombre: string, total: int}>}|null,
     *     usuarios: array{cuantos: int, barras: list<array{nombre: string, total: int}>},
     *     roles: list<array{id: int, nombre: string, total: int, cuantas: int, funciones: list<array{nombre: string, total: int, acciones: array<string, int>}>}>,
     * }
     */
    public function of(AuditoriaSearch $search): array
    {
        $breakdown = Desglose::of($search);
        // El mapa por horario y la línea de tiempo salen de la misma consulta.
        $perHour = $this->repository->perHour($search);
        $perDay = [];
        foreach ($perHour as ['dia' => $day, 'total' => $total]) {
            $perDay[$day] = ($perDay[$day] ?? 0) + $total;
        }

        return [
            'mapa' => [
                'horas' => MapaActividad::of($perHour)->days,
                'fechas' => $this->calendar($search, RangoFechas::of($perDay, $search->dateFrom, $search->dateTo)),
            ],
            'tiempo' => LineaTiempo::of($perDay, $search->dateFrom, $search->dateTo)->toArray(),
            'desglose' => $breakdown === null || $breakdown === Desglose::Accion
                ? null
                : ['tipo' => $breakdown->value, ...self::top($this->repository->totalsBy($search, $breakdown))],
            'acciones' => $search->action === '' ? self::top($this->repository->totalsBy($search, Desglose::Accion)) : null,
            'usuarios' => self::top($this->repository->totalsByUser($search)),
            'roles' => ActividadPorRol::of($this->repository->totalsByRole($search), self::TOP),
        ];
    }

    /**
     * @return array{desde: string, hasta: string, dias: array<string, array{total: int, acciones: array<string, int>}>}|null
     */
    private function calendar(AuditoriaSearch $search, ?RangoFechas $range): ?array
    {
        return $range === null ? null : [
            'desde' => $range->start->format('Y-m-d'),
            'hasta' => $range->end->format('Y-m-d'),
            'dias' => CalendarioActividad::of($this->repository->perDayAndAction($search)),
        ];
    }

    /**
     * @param  list<array{nombre: string, total: int}>  $groups
     * @return array{cuantos: int, barras: list<array{nombre: string, total: int}>}
     */
    private static function top(array $groups): array
    {
        return ['cuantos' => count($groups), 'barras' => array_slice($groups, 0, self::TOP)];
    }
}
