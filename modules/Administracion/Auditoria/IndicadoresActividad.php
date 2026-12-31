<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

/**
 * Los cuatro indicadores de actividad inusual de la pestaña de gráficas. Señalan
 * lo que ocurrió en las fechas del reporte y lo comparan con todo el historial
 * anterior a cada día, así que un caso no cambia cuando llegan registros nuevos.
 * Orientan una revisión: no prueban que algo esté mal.
 */
final readonly class IndicadoresActividad
{
    /**
     * Desde cuándo son comparables el volumen, las anulaciones y las horas.
     * Hasta el día anterior casi solo se auditaban la nómina y el presupuesto,
     * copiados de sus tablas con la hora adelantada (migraciones
     * 2026_05_14_000019 y 000020): con esa referencia, todo lo de después
     * parecería un aumento.
     */
    public const string SINCE = '2026-05-15';

    public function __construct(private AuditoriaRepository $repository)
    {
    }

    /**
     * @return list<array{clave: string, titulo: string, cantidad: int|null, unidad: string, resumen: string, criterio: string, aviso: string, casos: list<array{fecha: string, usuario: string, detectado: string, habitual: string, motivo: string, filtros: array<string, string|int>}>}> cantidad va null si no se puede calcular con los filtros, y el aviso dice por qué
     */
    public function of(AuditoriaSearch $search): array
    {
        return [$this->volume($search), $this->annulments($search), $this->hours($search), $this->edits($search)];
    }

    /**
     * @return array<string, mixed>
     */
    private function volume(AuditoriaSearch $search): array
    {
        $indicator = [
            'clave' => 'volumen',
            'titulo' => 'Volumen inusual por usuario',
            'resumen' => 'Días en que un usuario registró muchas más operaciones de las esperadas de él en esa fecha',
            'criterio' => 'Cada usuario se compara solo con su propio historial. «Habitual» es lo que registra en un día típico. El umbral es lo máximo esperado para esa fecha: tiene en cuenta cuánto varían sus días, la época del mes, los fines de semana y lo que suele hacer cada mes por esos días en cada función. Se señala un día con '
                .VolumenInusual::MIN_OPERATIONS.' operaciones o más que lo supere.',
        ];
        $reason = self::notComparable($search);
        if ($reason !== '') {
            return self::withoutData($indicator, $reason);
        }
        $rows = $this->repository->dailyByFunction($search);
        $from = max($search->dateFrom, self::SINCE);

        return $this->result($indicator, ['día', 'días'], VolumenInusual::find($rows, self::SINCE, $from), $this->notes($search, VolumenInusual::withoutHistory($rows, self::SINCE, $from)));
    }

    /**
     * @return array<string, mixed>
     */
    private function annulments(AuditoriaSearch $search): array
    {
        $indicator = [
            'clave' => 'anulaciones',
            'titulo' => 'Incremento de anulaciones',
            'resumen' => 'Días de un usuario, o semanas entre todos, con más anulaciones de lo habitual',
            'criterio' => 'Se señala el día en que un usuario anuló '.AnulacionesInusuales::MIN_PER_DAY.' registros o más, por encima de su límite habitual y del doble de su proporción normal; y la semana en que, entre todos, se anuló mucho más que en las anteriores.',
        ];
        $reason = self::notComparable($search) ?: ($search->action === '' || $search->action === 'anular' ? '' : 'La acción elegida en los filtros no es Anular.');
        if ($reason !== '') {
            return self::withoutData($indicator, $reason);
        }
        // La proporción necesita todas las acciones, aunque el filtro solo pida las anulaciones.
        $days = $this->repository->dailyByUser($search->with(action: ''), self::SINCE);
        $from = max($search->dateFrom, self::SINCE);

        return $this->result(
            $indicator,
            ['caso', 'casos'],
            AnulacionesInusuales::find($days, $from, weeks: $search->user === ''),
            $this->notes($search, VolumenInusual::withoutHistory($days, self::SINCE, $from)),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function hours(AuditoriaSearch $search): array
    {
        $indicator = [
            'clave' => 'horarios',
            'titulo' => 'Horarios poco frecuentes',
            'resumen' => 'Días en que un usuario registró a horas casi sin actividad en la entidad',
            'criterio' => 'Una hora es poco frecuente si en toda la entidad hubo actividad en ella en menos del '.(int) (HorarioPocoFrecuente::MAX_SHARE * 100).'% de los días anteriores del mismo tipo, hábil o fin de semana. «Habitual» dice en cuántos de esos días la hubo. Se necesitan '
                .HorarioPocoFrecuente::MIN_DAYS.' días de historial, y no se señala a quien ya trabajó a esa hora en tres días o más.',
        ];
        if (self::isBefore($search)) {
            return self::withoutData($indicator, self::beforeNotice());
        }
        $unreliable = $this->repository->functionsWithDisplacedTime(self::SINCE);
        $from = max($search->dateFrom, self::SINCE);
        $notes = $this->notes($search, []);
        if ($unreliable !== []) {
            $notes[] = 'No se incluyen las funciones que han guardado registros con la hora adelantada: '.implode(', ', array_map(static fn (string $name): string => $name === '' ? 'sin nombre' : $name, $unreliable)).'. Al abrir los registros de un caso pueden salir también los suyos.';
        }

        return $this->result($indicator, ['caso', 'casos'], HorarioPocoFrecuente::find(
            $this->repository->hourlyByUser(new AuditoriaSearch(dateTo: $search->dateTo), self::SINCE, $unreliable),
            $this->repository->hourlyByUser($search, $from, $unreliable),
            $from,
        ), $notes);
    }

    /**
     * @return array<string, mixed>
     */
    private function edits(AuditoriaSearch $search): array
    {
        $indicator = [
            'clave' => 'ediciones',
            'titulo' => 'Ediciones repetidas',
            'resumen' => 'Registros editados en un mismo día muchas más veces de lo usual en su función',
            'criterio' => 'Cada registro se compara con los que se editaron antes en su misma función. «Habitual» son las ediciones que recibe en un día un registro típico, y el umbral, lo máximo esperado según cuánto varían. Se señala el que recibe '.EdicionesRepetidas::MIN_EDITS.' o más en un día y lo supera. Se necesitan '
                .EdicionesRepetidas::MIN_RECORDS.' casos anteriores, y no entran las funciones que guardan siempre el mismo consecutivo.',
        ];
        if ($search->action !== '' && $search->action !== 'editar') {
            return self::withoutData($indicator, 'La acción elegida en los filtros no es Editar.');
        }
        ['casos' => $cases, 'sin_historial' => $unknown] = EdicionesRepetidas::find(
            $this->repository->editsPerRecord(new AuditoriaSearch(dateTo: $search->dateTo, moduleId: $search->moduleId, function: $search->function)),
            $this->repository->editsPerRecord($search),
            $search->dateFrom,
        );

        return $this->result($indicator, ['caso', 'casos'], $cases, $unknown === 0 ? [] : [
            $unknown.($unknown === 1 ? ' registro' : ' registros').' con '.EdicionesRepetidas::MIN_EDITS.' ediciones o más en un día no se '.($unknown === 1 ? 'pudo' : 'pudieron')
                .' comparar: su función aún no tenía historial suficiente.',
        ]);
    }

    /**
     * @param  array<string, string>  $indicator
     * @param  array{string, string}  $unit  en singular y en plural
     * @param  list<CasoInusual>  $cases
     * @param  list<string>  $notes
     * @return array<string, mixed>
     */
    private function result(array $indicator, array $unit, array $cases, array $notes): array
    {
        usort($cases, static fn (CasoInusual $one, CasoInusual $other): int => $other->to <=> $one->to);
        $names = $this->repository->userNames(array_values(array_unique(array_merge(...array_map(static fn (CasoInusual $case): array => $case->userIds, $cases)))));

        return [
            ...$indicator,
            'cantidad' => count($cases),
            'unidad' => count($cases) === 1 ? $unit[0] : $unit[1],
            'aviso' => implode(' ', $notes),
            'casos' => array_map(static fn (CasoInusual $case): array => $case->toArray($names), $cases),
        ];
    }

    /**
     * @param  array<string, string>  $indicator
     * @return array<string, mixed>
     */
    private static function withoutData(array $indicator, string $reason): array
    {
        return [...$indicator, 'cantidad' => null, 'unidad' => '', 'aviso' => $reason, 'casos' => []];
    }

    /**
     * @param  list<int>  $withoutHistory  los usuarios que no se pudieron comparar
     * @return list<string>
     */
    private function notes(AuditoriaSearch $search, array $withoutHistory): array
    {
        $notes = [];
        if ($search->dateFrom < self::SINCE) {
            $notes[] = 'Se evalúa desde el '.CasoInusual::day(self::SINCE).': antes la auditoría casi solo registraba nómina y presupuesto.';
        }
        if ($withoutHistory !== []) {
            $notes[] = 'Sin historial suficiente para compararlos: '.implode(', ', $this->repository->userNames($withoutHistory)).'.';
        }

        return $notes;
    }

    /** Por qué lo de un usuario no se puede comparar con su historial; '' si se puede. */
    private static function notComparable(AuditoriaSearch $search): string
    {
        return match (true) {
            self::isBefore($search) => self::beforeNotice(),
            $search->reference !== '' => 'No se calcula con el filtro de consecutivo: un solo registro no muestra lo habitual de un usuario.',
            default => '',
        };
    }

    private static function isBefore(AuditoriaSearch $search): bool
    {
        return $search->dateTo !== '' && $search->dateTo < self::SINCE;
    }

    private static function beforeNotice(): string
    {
        return 'Las fechas elegidas son anteriores al '.CasoInusual::day(self::SINCE).', cuando la auditoría casi solo registraba nómina y presupuesto.';
    }
}
