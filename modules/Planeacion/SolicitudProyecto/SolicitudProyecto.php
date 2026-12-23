<?php

declare(strict_types=1);

namespace Modules\Planeacion\SolicitudProyecto;

use DateTimeImmutable;
use Modules\Planeacion\Documentos\Componente;
use Modules\Planeacion\Documentos\VigenciasFuturas;

/**
 * Una solicitud de proyecto como se imprime.
 */
final readonly class SolicitudProyecto
{
    /** El documento "Solicitud de proyecto" de Firmas pdf (`adm_firma`). */
    public const int FIRMA = 2;

    /**
     * @param  list<Componente>  $componentes
     */
    public function __construct(
        public int $numero,
        public DateTimeImmutable $fecha,
        public DateTimeImmutable $vencimiento,
        public bool $anulada,
        public string $objeto,
        public int $areaId,
        public string $area,
        public float $total,
        public array $componentes,
        public ?VigenciasFuturas $vigenciasFuturas,
    ) {
    }

    /**
     * @param  array<string, mixed>  $fila  la de SolicitudProyectoRepository::documento()
     */
    public static function fromRow(array $fila): self
    {
        return new self(
            (int) $fila['id'],
            new DateTimeImmutable((string) $fila['fecha_solicitud']),
            new DateTimeImmutable((string) $fila['fecha_vencimiento']),
            $fila['estado'] === 'N',
            (string) $fila['objeto'],
            (int) $fila['solicita'],
            (string) $fila['nombre_solicita'],
            (float) $fila['total'],
            array_map(Componente::fromRow(...), array_values($fila['detalle'] ?? [])),
            VigenciasFuturas::fromSolicitud($fila),
        );
    }
}
