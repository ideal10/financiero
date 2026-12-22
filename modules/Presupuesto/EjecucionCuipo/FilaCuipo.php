<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionCuipo;

use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;

/**
 * Una fila de la ejecución CUIPO: una cuenta mayor (A), una cuenta CCPET
 * (C), un proyecto (R) o un CPC (P). El presupuesto de inversión se guarda
 * por proyecto, sin cuenta ni CPC: solo lo llevan los proyectos cuando se
 * agrupa por proyecto y la cuenta 2.3 cuando se agrupa por cuenta
 * (`conPresupuesto`); las demás filas llevan solo la ejecución.
 */
final readonly class FilaCuipo
{
    public const string MAYOR = 'A';

    public const string CUENTA = 'C';

    public const string PROYECTO = 'R';

    public const string CPC = 'P';

    public const array NOMBRES_TIPO = [self::MAYOR => 'Mayor', self::CUENTA => 'Cuenta', self::PROYECTO => 'Proyecto', self::CPC => 'CPC'];

    /** Las columnas (de ValoresEjecucion::completos()) que solo tienen las filas con presupuesto. */
    private const array DE_PRESUPUESTO = ['inicial', 'adicion', 'reduccion', 'credito', 'contracredito', 'definitivo', 'saldo'];

    /** Las columnas de valores, en el orden de la pantalla y de los archivos. */
    public const array COLUMNAS = ['inicial', 'adicion', 'reduccion', 'credito', 'contracredito', 'definitivo', 'cdp', 'rp', 'cxp', 'egreso', 'saldo'];

    public function __construct(
        public string $tipo,
        public int $profundidad,
        public ValoresEjecucion $valores,
        public bool $conPresupuesto = false,
        public string $cuenta = '',
        public string $nombreCuenta = '',
        public string $programatico = '',
        public string $bpim = '',
        public string $nombreProyecto = '',
        public string $cpc = '',
        public string $nombreCpc = '',
        public string $fuente = '',
        public string $nombreFuente = '',
        public string $seccion = '',
        public string $vigenciaGasto = '',
        public string $medioPago = '',
        public string $unidad = '',
    ) {
    }

    /**
     * Lo que identifica la fila: el programático con el BPIN, la cuenta o el CPC.
     */
    public function codigo(): string
    {
        return match ($this->tipo) {
            self::PROYECTO => trim($this->programatico.'-'.$this->bpim, '-'),
            self::CPC => $this->cpc === '' ? 'Sin CPC' : 'CPC '.$this->cpc,
            default => $this->cuenta,
        };
    }

    public function nombre(): string
    {
        return match ($this->tipo) {
            self::PROYECTO => $this->nombreProyecto,
            self::CPC => $this->nombreCpc,
            default => $this->nombreCuenta,
        };
    }

    /**
     * Si la fila va en amarillo, como en las otras ejecuciones: saldo
     * negativo, o disponibilidad menor que compromisos, compromisos menor que
     * obligaciones u obligaciones menor que pagos. Sin presupuesto no hay
     * saldo, así que solo cuenta la ejecución.
     */
    public function alerta(): bool
    {
        $valores = $this->valores;
        if ($this->conPresupuesto) {
            return $valores->alerta();
        }

        return $valores->cdp < $valores->rp || $valores->rp < $valores->cxp || $valores->cxp < $valores->egreso;
    }

    /**
     * Las columnas de COLUMNAS; null en las de presupuesto si la fila no lo lleva.
     *
     * @return array<string, float|null>
     */
    public function columnas(): array
    {
        $valores = $this->valores->completos();
        $columnas = [];
        foreach (self::COLUMNAS as $columna) {
            $columnas[$columna] = $this->conPresupuesto || ! in_array($columna, self::DE_PRESUPUESTO, true) ? $valores[$columna] : null;
        }

        return $columnas;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'tipo' => $this->tipo,
            'profundidad' => $this->profundidad,
            'codigo' => $this->codigo(),
            'nombre' => $this->nombre(),
            'cuenta' => $this->cuenta,
            'programatico' => $this->programatico,
            'bpim' => $this->bpim,
            'cpc' => $this->cpc,
            'nombre_cpc' => $this->nombreCpc,
            'fuente' => $this->fuente,
            'nombre_fuente' => $this->nombreFuente,
            'seccion' => $this->seccion,
            'vigencia_gasto' => $this->vigenciaGasto,
            'medio_pago' => $this->medioPago,
            'unidad' => $this->unidad,
            'alerta' => $this->alerta(),
            'valores' => $this->columnas(),
        ];
    }
}
