<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastos;

/**
 * Una fila de la ejecución de gastos: una cuenta mayor o un nivel del
 * programático (tipo A, la suma de las filas que tiene debajo) o un rubro
 * (tipo C). Los rubros de inversión son el proyecto (BPIN) con su
 * programático, fuente, dependencia, vigencia del gasto y medio de pago.
 */
final readonly class FilaEjecucion
{
    public const string MAYOR = 'A';

    public const string RUBRO = 'C';

    public const string CUENTA = 'cuenta';

    public const string SECTOR = 'sector';

    public const string PROGRAMA = 'programa';

    public const string SUBPROGRAMA = 'subprograma';

    public const string PRODUCTO = 'producto';

    public const string PROGRAMATICO = 'programatico';

    public const string PROYECTO = 'proyecto';

    public function __construct(
        public string $clase,
        public string $tipo,
        public string $nivel,
        public int $profundidad,
        public string $codigo,
        public string $nombre,
        public ValoresEjecucion $valores,
        public string $fuente = '',
        public string $nombreFuente = '',
        public string $seccion = '',
        public string $vigenciaGasto = '',
        public string $medioPago = '',
        public string $unidad = '',
        public string $nombreUnidad = '',
        public string $cuenta = '',
        public string $programatico = '',
        public string $bpim = '',
    ) {
    }

    public function esRubro(): bool
    {
        return $this->tipo === self::RUBRO;
    }

    /**
     * La misma fila como rubro (tipo C): el último nivel que se muestra
     * cuando la ejecución de inversión se corta en un nivel del programático.
     */
    public function comoRubro(): self
    {
        return new self(
            $this->clase,
            self::RUBRO,
            $this->nivel,
            $this->profundidad,
            $this->codigo,
            $this->nombre,
            $this->valores,
            $this->fuente,
            $this->nombreFuente,
            $this->seccion,
            $this->vigenciaGasto,
            $this->medioPago,
            $this->unidad,
            $this->nombreUnidad,
            $this->cuenta,
            $this->programatico,
            $this->bpim,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'clase' => $this->clase,
            'tipo' => $this->tipo,
            'nivel' => $this->nivel,
            'profundidad' => $this->profundidad,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'fuente' => $this->fuente,
            'nombre_fuente' => $this->nombreFuente,
            'seccion' => $this->seccion,
            'vigencia_gasto' => $this->vigenciaGasto,
            'medio_pago' => $this->medioPago,
            'unidad' => $this->unidad,
            'nombre_unidad' => $this->nombreUnidad,
            'cuenta' => $this->cuenta,
            'programatico' => $this->programatico,
            'bpim' => $this->bpim,
            'alerta' => $this->esRubro() && $this->valores->alerta(),
            'valores' => $this->valores->completos(),
        ];
    }
}
