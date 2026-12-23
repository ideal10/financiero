<?php

declare(strict_types=1);

namespace Modules\Planeacion\Documentos;

/**
 * Las vigencias futuras de una solicitud: el acuerdo que las autoriza y su
 * valor por año.
 */
final readonly class VigenciasFuturas
{
    /**
     * @param  list<array{vigencia: string, sector: string, fuente: string, proyecto: string, valor: float}>  $filas
     */
    public function __construct(
        public string $acuerdo,
        public string $objeto,
        public float $total,
        public array $filas,
    ) {
    }

    /**
     * @param  array<string, mixed>  $solicitud  la fila de `plan_solicitud_proyectos_cab` con sus `vigencias_futuras`
     * @return self|null  null si la solicitud no compromete vigencias futuras
     */
    public static function fromSolicitud(array $solicitud): ?self
    {
        $total = (float) ($solicitud['total_vigencia_futura'] ?? 0);
        if ($total <= 0) {
            return null;
        }

        return new self(
            (string) $solicitud['numero_vigencia_futura'],
            (string) $solicitud['objeto_vigencia_futura'],
            $total,
            array_map(static fn (array $fila): array => [
                'vigencia' => (string) $fila['vigencia'],
                'sector' => (string) $fila['sector'],
                'fuente' => (string) $fila['fuente'],
                'proyecto' => (string) $fila['proyecto'],
                'valor' => (float) $fila['valor'],
            ], array_values($solicitud['vigencias_futuras'] ?? [])),
        );
    }
}
