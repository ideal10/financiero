<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

/**
 * Los registros que se editaron en un mismo día muchas más veces de lo usual en
 * su función. El límite es de cada función: una liquidación de nómina guarda
 * decenas de ediciones, una por empleado, y un certificado casi siempre una.
 */
final readonly class EdicionesRepetidas
{
    public const int MIN_EDITS = 5;

    /** Los registros editados antes en la función que hacen falta para saber qué es usual en ella. */
    public const int MIN_RECORDS = 10;

    /**
     * @param  list<array{modulo_id: int, funcion: string, consecutivo: string, dia: string, total: int, minutos: int, usuarios: list<int>}>  $edited  cada registro editado en cada día, en orden y de todo el historial
     * @param  list<array{modulo_id: int, funcion: string, consecutivo: string, dia: string, total: int, minutos: int, usuarios: list<int>}>  $searched  los que cumplen los filtros, que son los que se señalan
     * @param  string  $from  desde qué día se señala, en Y-m-d
     * @return array{casos: list<CasoInusual>, sin_historial: int} sin_historial son los registros con MIN_EDITS ediciones o más que no se pudieron comparar
     */
    public static function find(array $edited, array $searched, string $from): array
    {
        $generic = self::genericReferences($edited);
        $toCheck = [];
        foreach ($searched as $row) {
            $toCheck[self::key($row).'|'.$row['dia']] = $row;
        }

        $cases = [];
        $history = [];
        $unknown = 0;
        foreach ($edited as $row) {
            $key = self::key($row);
            if (isset($generic[$key]) || ! HistorialRegistro::identifies($row['consecutivo'])) {
                continue;
            }
            $function = self::functionKey($row);
            $past = $history[$function] ?? [];
            $history[$function][] = $row['total'];
            $found = $toCheck[$key.'|'.$row['dia']] ?? null;
            if ($found === null || $row['dia'] < $from || $found['total'] < self::MIN_EDITS) {
                continue;
            }
            if (count($past) < self::MIN_RECORDS) {
                $unknown++;

                continue;
            }
            $usual = LimiteHabitual::of($past);
            if ($found['total'] > $usual->limit) {
                $cases[] = self::case($found, $usual);
            }
        }

        return ['casos' => $cases, 'sin_historial' => $unknown];
    }

    /**
     * Los consecutivos que no son de un registro: algunas pantallas guardan
     * siempre el mismo ("1"), y juntarían las ediciones de registros distintos.
     * Se reconocen porque están en la mitad o más de los días en que se editó
     * algo en la función.
     *
     * @param  list<array{modulo_id: int, funcion: string, consecutivo: string, dia: string, total: int, minutos: int, usuarios: list<int>}>  $edited
     * @return array<string, true>
     */
    private static function genericReferences(array $edited): array
    {
        $functionDays = [];
        $recordDays = [];
        foreach ($edited as $row) {
            $functionDays[self::functionKey($row)][$row['dia']] = true;
            $recordDays[self::key($row)] ??= ['funcion' => self::functionKey($row), 'dias' => 0];
            $recordDays[self::key($row)]['dias']++;
        }

        return array_map(static fn (): true => true, array_filter(
            $recordDays,
            static fn (array $record): bool => $record['dias'] >= 5 && $record['dias'] >= count($functionDays[$record['funcion']]) / 2,
        ));
    }

    /**
     * @param  array{modulo_id: int, funcion: string, consecutivo: string, dia: string, total: int, minutos: int, usuarios: list<int>}  $row
     */
    private static function case(array $row, LimiteHabitual $usual): CasoInusual
    {
        $time = $row['minutos'] < 60 ? max(1, $row['minutos']).' min' : intdiv($row['minutos'], 60).' h '.($row['minutos'] % 60).' min';
        $typical = CasoInusual::typical($usual->usual).($usual->usual === 1.0 ? ' edición' : ' ediciones');

        return new CasoInusual(
            $row['dia'],
            $row['dia'],
            $row['usuarios'],
            number_format($row['total']).' ediciones en '.$time,
            $typical.' al día',
            "{$row['funcion']}, consecutivo {$row['consecutivo']}: se editó ".number_format($row['total'])." veces en el día, cuando un registro típico de esa función recibe {$typical}. Superó el umbral esperado de "
                .CasoInusual::number(floor($usual->limit)).'.',
            ['modulo' => $row['modulo_id'], 'funcion' => $row['funcion'], 'consecutivo' => $row['consecutivo'], 'accion' => 'editar'],
        );
    }

    /**
     * @param  array{modulo_id: int, funcion: string, ...}  $row
     */
    private static function functionKey(array $row): string
    {
        return $row['modulo_id'].'|'.AuditoriaRepository::folded($row['funcion']);
    }

    /**
     * @param  array{modulo_id: int, funcion: string, consecutivo: string, ...}  $row
     */
    private static function key(array $row): string
    {
        return self::functionKey($row).'|'.$row['consecutivo'];
    }
}
