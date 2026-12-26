<?php

declare(strict_types=1);

namespace Modules\Planeacion\RadiografiaProyecto;

/** Un CDP, RP, obligación o egreso del proyecto, con lo que le corresponde a él. */
final readonly class DocumentoEjecucion
{
    public const string CDP = 'CDP';

    public const string RP = 'RP';

    public const string OBLIGACION = 'Obligación';

    public const string NOMINA = 'Nómina';

    public const string EGRESO = 'Egreso';

    public const string EGRESO_NOMINA = 'Egreso de nómina';

    /**
     * @param  float  $valor  sin lo reversado
     * @param  list<string>  $fuentes
     * @param  list<string>  $cdps
     * @param  list<string>  $rps
     */
    public function __construct(
        public string $clase,
        public string $numero,
        public string $vigencia,
        public string $fecha,
        public string $objeto,
        public float $valor,
        public float $reversado,
        public array $fuentes,
        public array $cdps,
        public array $rps,
    ) {
    }
}
