<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use DateTimeImmutable;

/**
 * Con el salario de qué cargo se paga a una persona cada día. Es el que tiene, menos en un
 * encargo sin diferencia salarial: mientras el titular recibe su sueldo, a quien lo reemplaza
 * se le paga el de su propio cargo (Ley 344 de 1996, art. 18).
 */
final readonly class CargosContrato
{
    /** @param  list<object>  $filas  las de hum_contratos_cargos, de la primera a la última */
    public function __construct(private array $filas)
    {
    }

    /**
     * Antes del primero registrado, el de ingreso.
     *
     * @param  string  $fecha  Y-m-d
     */
    public function pagado(string $fecha): ?int
    {
        $propio = $pagado = null;
        foreach ($this->filas as $fila) {
            if ($pagado !== null && (string) $fila->desde > $fecha) {
                break;
            }
            $esEncargo = $fila->motivo === MotivoCargo::Encargo->value;
            if (! $esEncargo) {
                $propio = (int) $fila->cargo_id;
            }
            $pagado = $esEncargo && ($fila->paga_diferencia ?? null) === 'N' ? $propio : (int) $fila->cargo_id;
        }

        return $pagado;
    }

    /**
     * Los días seguidos que se pagan con el mismo cargo, entre dos fechas que se incluyen.
     *
     * @param  string  $desde  Y-m-d
     * @param  string  $hasta  Y-m-d
     * @return list<array{cargo: int|null, desde: string, hasta: string}>
     */
    public function tramos(string $desde, string $hasta): array
    {
        if ($desde > $hasta) {
            return [];
        }
        $tramos = [];
        $cambios = array_filter(array_map(static fn (object $fila): string => (string) $fila->desde, $this->filas), static fn (string $dia): bool => $dia > $desde && $dia <= $hasta);
        foreach ([$desde, ...$cambios] as $dia) {
            $cargo = $this->pagado($dia);
            if ($tramos !== [] && end($tramos)['cargo'] === $cargo) {
                continue;
            }
            if ($tramos !== []) {
                $tramos[count($tramos) - 1]['hasta'] = (new DateTimeImmutable($dia))->modify('-1 day')->format('Y-m-d');
            }
            $tramos[] = ['cargo' => $cargo, 'desde' => $dia, 'hasta' => $hasta];
        }

        return $tramos;
    }

    /** Si entre esas fechas hay un encargo del que no se dijo si se paga la diferencia: se paga, como antes de preguntarlo. */
    public function tieneEncargoSinRespuesta(string $desde, string $hasta): bool
    {
        return array_any($this->filas, static fn (object $fila): bool => $fila->motivo === MotivoCargo::Encargo->value && ($fila->paga_diferencia ?? null) === null && (string) $fila->desde <= $hasta && ($fila->hasta === null || (string) $fila->hasta >= $desde));
    }
}
