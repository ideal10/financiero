<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Tablero;

use DateTimeImmutable;
use Modules\Presupuesto\ConsolidadoRp\ObligacionPendiente;

/**
 * Un CDP con saldo por comprometer, o un RP con saldo por obligar o por pagar,
 * con todos sus rubros sumados y su edad a la fecha de corte.
 */
final readonly class DocumentoPendiente
{
    /** Los rangos de edad: el último día de cada uno; el que sigue no tiene fin. */
    private const array LIMITES = [30, 90, 180, 270];

    /**
     * @param  string  $entidad  la entidad de la red si no es la propia: su documento no se puede abrir desde aquí
     * @param  list<ObligacionPendiente>  $obligaciones  las de un RP por pagar, que no se han pagado del todo
     */
    public function __construct(
        public string $numero,
        public string $vigencia,
        public string $fecha,
        public int $dias,
        public string $documento,
        public string $tercero,
        public string $objeto,
        public float $valor,
        public float $ejecutado,
        public string $entidad = '',
        public array $obligaciones = [],
    ) {
    }

    /** Los días entre la fecha del documento y la de corte. */
    public static function edad(string $fecha, string $corte): int
    {
        return (int) (new DateTimeImmutable(substr($fecha, 0, 10)))->diff(new DateTimeImmutable($corte))->format('%r%a');
    }

    public function saldo(): float
    {
        return round($this->valor - $this->ejecutado, 2) + 0.0;
    }

    /** El rango de edad: su posición en porEdad(). */
    public function rango(): int
    {
        foreach (self::LIMITES as $posicion => $limite) {
            if ($this->dias <= $limite) {
                return $posicion;
            }
        }

        return count(self::LIMITES);
    }

    /**
     * El saldo y la cantidad de documentos de cada rango de edad, del más
     * nuevo al más viejo, con los que quedan en cero.
     *
     * @param  list<self>  $documentos
     * @return list<array{nombre: string, cantidad: int, saldo: float}>
     */
    public static function porEdad(array $documentos): array
    {
        $rangos = [];
        $desde = 0;
        foreach (self::LIMITES as $limite) {
            $rangos[] = ['nombre' => "{$desde} a {$limite} días", 'cantidad' => 0, 'saldo' => 0.0];
            $desde = $limite + 1;
        }
        $rangos[] = ['nombre' => 'Más de '.($desde - 1).' días', 'cantidad' => 0, 'saldo' => 0.0];
        foreach ($documentos as $documento) {
            $rangos[$documento->rango()]['cantidad']++;
            $rangos[$documento->rango()]['saldo'] = round($rangos[$documento->rango()]['saldo'] + $documento->saldo(), 2);
        }

        return $rangos;
    }

    /**
     * El saldo de cada tercero, de mayor a menor.
     *
     * @param  list<self>  $documentos
     * @return list<array{documento: string, nombre: string, cantidad: int, saldo: float}>
     */
    public static function porTercero(array $documentos): array
    {
        $terceros = [];
        foreach ($documentos as $documento) {
            $tercero = $terceros[$documento->documento] ?? ['documento' => $documento->documento, 'nombre' => $documento->tercero !== '' ? $documento->tercero : 'Sin nombre registrado', 'cantidad' => 0, 'saldo' => 0.0];
            $tercero['cantidad']++;
            $tercero['saldo'] = round($tercero['saldo'] + $documento->saldo(), 2);
            $terceros[$documento->documento] = $tercero;
        }
        usort($terceros, static fn (array $uno, array $otro): int => $otro['saldo'] <=> $uno['saldo']);

        return $terceros;
    }

    /**
     * @return array{numero: string, vigencia: string, fecha: string, dias: int, rango: int, documento: string, tercero: string, objeto: string, valor: float, ejecutado: float, saldo: float, entidad: string, obligaciones: list<array{numero: string, saldo: float|null, nomina: bool}>}
     */
    public function toArray(): array
    {
        return [
            'numero' => $this->numero,
            'vigencia' => $this->vigencia,
            'fecha' => implode('/', array_reverse(explode('-', substr($this->fecha, 0, 10)))),
            'dias' => $this->dias,
            'rango' => $this->rango(),
            'documento' => $this->documento,
            'tercero' => $this->tercero,
            'objeto' => $this->objeto,
            'valor' => $this->valor,
            'ejecutado' => $this->ejecutado,
            'saldo' => $this->saldo(),
            'entidad' => $this->entidad,
            'obligaciones' => array_map(static fn (ObligacionPendiente $obligacion): array => $obligacion->toArray(), $this->obligaciones),
        ];
    }
}
