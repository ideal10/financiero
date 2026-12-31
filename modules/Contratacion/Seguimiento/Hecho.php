<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

use Modules\Planeacion\RadiografiaProyecto\Enlace;

/** Un hecho de la línea de tiempo de un contrato. */
final readonly class Hecho
{
    public const string PLANEACION = 'planeacion';

    public const string PRESUPUESTO = 'presupuesto';

    public const string CONTRATO = 'contrato';

    public const string EJECUCION = 'ejecucion';

    public const string PAGOS = 'pagos';

    public const string ARCHIVOS = 'archivos';

    /** Las etapas, en el orden del proceso. */
    public const array ETAPAS = [
        self::PLANEACION => 'Planeación',
        self::PRESUPUESTO => 'Presupuesto',
        self::CONTRATO => 'Contrato',
        self::EJECUCION => 'Ejecución',
        self::PAGOS => 'Pagos',
        self::ARCHIVOS => 'Archivos',
    ];

    /**
     * @param  string  $fecha  aaaa-mm-dd
     * @param  string  $archivo  el PDF, como lo guarda DocumentoContrato
     * @param  bool  $previsto  todavía no ha pasado
     */
    public function __construct(
        public string $etapa,
        public string $fecha,
        public string $titulo,
        public string $detalle = '',
        public ?float $valor = null,
        public ?Enlace $enlace = null,
        public string $archivo = '',
        public bool $previsto = false,
    ) {
    }
}
