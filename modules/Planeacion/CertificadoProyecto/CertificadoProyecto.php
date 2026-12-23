<?php

declare(strict_types=1);

namespace Modules\Planeacion\CertificadoProyecto;

use DateTimeImmutable;
use Modules\Planeacion\Documentos\Componente;
use Modules\Planeacion\Documentos\VigenciasFuturas;

/**
 * Un certificado de proyecto como se imprime.
 */
final readonly class CertificadoProyecto
{
    /** El documento "Certificado de proyecto" de Firmas pdf (`adm_firma`). */
    public const int FIRMA = 1;

    /** El estado de uno que no está anulado (`contrasolicitudproyecto.estado`). */
    public const string VIGENTE = 'CE';

    public const string ANULADO = 'N';

    /** Los estados de Buscar. */
    public const array ESTADOS = [self::VIGENTE => 'Vigente', self::ANULADO => 'Anulado'];

    /**
     * @param  list<Componente>  $componentes
     */
    public function __construct(
        public string $numero,
        public string $vigencia,
        public DateTimeImmutable $fecha,
        public DateTimeImmutable $fechaSolicitud,
        public bool $anulado,
        public string $objeto,
        public string $area,
        public float $total,
        public array $componentes,
        public ?VigenciasFuturas $vigenciasFuturas,
    ) {
    }

    /**
     * @param  array<string, mixed>  $fila  la de CertificadoProyectoRepository::documento()
     */
    public static function fromRow(array $fila): self
    {
        $solicitud = $fila['solicitud'];

        return new self(
            (string) $fila['consecutivo'],
            (string) $fila['vigencia'],
            new DateTimeImmutable((string) $fila['fecha']),
            new DateTimeImmutable((string) $solicitud['fecha_solicitud']),
            $fila['estado'] === 'N',
            (string) $solicitud['objeto'],
            (string) $solicitud['nombre_solicita'],
            (float) $solicitud['total'],
            array_map(Componente::fromRow(...), array_values($solicitud['detalle'] ?? [])),
            VigenciasFuturas::fromSolicitud($solicitud),
        );
    }

    /** Lo que certifica quien firma; con el espacio en blanco si no hay firmante. */
    public function declaracion(string $firmante, string $cargo, string $entidad): string
    {
        $firmante = $firmante !== '' ? $firmante : str_repeat('_', 52);
        $cargo = $cargo !== '' ? $cargo : 'profesional del banco de programa de proyectos';

        return "El (La) suscrito(a) {$firmante}, en calidad de {$cargo} del {$entidad} certifica a solicitud de {$this->area} con el objeto contractual '{$this->objeto}' en fundamento de los siguientes componentes:";
    }
}
