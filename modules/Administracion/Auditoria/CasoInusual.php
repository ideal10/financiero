<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use DateTimeImmutable;

/**
 * Una actividad que un indicador señala para revisar, con lo que la hace
 * distinta de lo habitual. No dice que algo esté mal.
 */
final readonly class CasoInusual
{
    /**
     * @param  string  $from  el primer día, en Y-m-d
     * @param  string  $to  el último; el mismo si es de un solo día
     * @param  list<int>  $userIds  quiénes lo hicieron; vacía si es de todos
     * @param  string  $found  lo detectado: "135 operaciones"
     * @param  string  $usual  lo habitual: "21 al día"
     * @param  string  $reason  por qué se señala
     * @param  array<string, string|int>  $filters  los que muestran sus registros en auditoria/datos, además de las fechas
     */
    public function __construct(
        public string $from,
        public string $to,
        public array $userIds,
        public string $found,
        public string $usual,
        public string $reason,
        public array $filters,
    ) {
    }

    /**
     * @param  array<int, string>  $names  nombre de cada usuario
     * @return array{fecha: string, usuario: string, detectado: string, habitual: string, motivo: string, filtros: array<string, string|int>}
     */
    public function toArray(array $names): array
    {
        $day = self::day($this->from);

        return [
            'fecha' => $this->from === $this->to ? $day : $day.' a '.self::day($this->to),
            'usuario' => $this->userIds === [] ? 'Varios usuarios' : implode(', ', array_map(static fn (int $id): string => $names[$id], $this->userIds)),
            'detectado' => $this->found,
            'habitual' => $this->usual,
            'motivo' => $this->reason,
            'filtros' => ['fecha_inicial' => $this->from, 'fecha_final' => $this->to, ...$this->filters],
        ];
    }

    /** La mitad de una serie, que puede quedar entre dos enteros: "unas 21", "3 o 4". */
    public static function typical(float $median): string
    {
        $below = (int) floor($median);

        return match (true) {
            $median !== (float) $below => "{$below} o ".($below + 1),
            $below === 1 => '1',
            default => 'unas '.number_format($below),
        };
    }

    /** Una cantidad habitual, que puede quedar entre dos enteros: 21, 4.5. */
    public static function number(float $value): string
    {
        return number_format($value, fmod($value, 1.0) === 0.0 ? 0 : 1);
    }

    /** 2026-12-07 => 07/12/2026 */
    public static function day(string $date): string
    {
        return (new DateTimeImmutable($date))->format('d/m/Y');
    }
}
