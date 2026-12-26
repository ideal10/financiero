<?php

declare(strict_types=1);

namespace Modules\Presupuesto;

use Illuminate\Database\Query\Builder;

/**
 * El documento anterior y el siguiente de una solicitud, un CDP o un RP. Al
 * editar, su fecha tiene que quedar entre las de los dos: el guardado los usa
 * para rechazar y la pantalla, para mostrar el rango.
 */
final readonly class DocumentosVecinos
{
    /**
     * @param  array{number: int, date: string}|null  $previous
     * @param  array{number: int, date: string}|null  $next
     */
    private function __construct(public ?array $previous, public ?array $next)
    {
    }

    /**
     * @param  Builder  $documents  los de la vigencia que cuentan, sin los anulados
     */
    public static function of(Builder $documents, string $numberColumn, string $dateColumn, int $number): self
    {
        $nearest = static function (string $operator, string $direction) use ($documents, $numberColumn, $dateColumn, $number): ?array {
            $row = $documents->clone()
                ->where($numberColumn, $operator, $number)
                ->orderBy($numberColumn, $direction)
                ->first([$numberColumn, $dateColumn]);

            return $row === null ? null : ['number' => (int) $row->{$numberColumn}, 'date' => (string) $row->{$dateColumn}];
        };

        return new self($nearest('<', 'desc'), $nearest('>', 'asc'));
    }

    /**
     * @return array{fecha_minima: string|null, fecha_maxima: string|null} Y-m-d, o null si por ese lado no hay límite
     */
    public function range(): array
    {
        return ['fecha_minima' => $this->previous['date'] ?? null, 'fecha_maxima' => $this->next['date'] ?? null];
    }
}
