<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastos;

/**
 * Los nombres que necesita el árbol de la ejecución de gastos: las cuentas
 * CCPET de la versión vigente (con auxiliar: `codigo-auxiliar` y
 * `nombre-nombre auxiliar`, como la legacy), los niveles del programático
 * (sector, programa, subprograma, producto, indicador), los proyectos por
 * BPIN y las fuentes.
 */
final readonly class CatalogoEjecucion
{
    /**
     * @param  array<string, array{nombre: string, tipo: string}>  $cuentas
     * @param  array<string, string>  $sectores
     * @param  array<string, string>  $programas
     * @param  array<string, string>  $subprogramas
     * @param  array<string, string>  $productos
     * @param  array<string, string>  $programaticos
     * @param  array<string, array{nombre: string, subprogramas: array<string, string>}>  $proyectos  por BPIN: el nombre y el subprograma de cada programático
     * @param  array<string, string>  $fuentes
     */
    public function __construct(
        public array $cuentas = [],
        public array $sectores = [],
        public array $programas = [],
        public array $subprogramas = [],
        public array $productos = [],
        public array $programaticos = [],
        public array $proyectos = [],
        public array $fuentes = [],
    ) {
    }

    /**
     * Las cuentas mayores (tipo A) de una cuenta, de la más general a la más
     * específica: los prefijos del código hasta cada punto que están en el
     * catálogo. Una cuenta con auxiliar (`2.1.1.01-01`) cuelga, como en la
     * legacy, de las mayores de su cuenta, no de la cuenta misma.
     *
     * @return list<string>
     */
    public function mayoresDe(string $cuenta): array
    {
        $mayores = [];
        $posicion = 0;
        while (($punto = strpos($cuenta, '.', $posicion)) !== false) {
            $prefijo = substr($cuenta, 0, $punto);
            if (str_contains($prefijo, '-')) {
                break;
            }
            if (($this->cuentas[$prefijo]['tipo'] ?? '') === FilaEjecucion::MAYOR) {
                $mayores[] = $prefijo;
            }
            $posicion = $punto + 1;
        }

        return $mayores;
    }

    public function nombreCuenta(string $cuenta): string
    {
        return $this->cuentas[$cuenta]['nombre'] ?? '';
    }

    public function nombreFuente(string $fuente): string
    {
        return $this->fuentes[$fuente] ?? '';
    }

    /**
     * El subprograma del proyecto en ese programático (o en cualquiera del
     * proyecto). Sin proyecto (un egreso de nómina sin BPIN, un BPIN que no
     * está en el banco), el de otro proyecto con ese programático; si no hay,
     * ''.
     */
    public function subprogramaDe(string $bpim, string $programatico): string
    {
        $subprogramas = $this->proyectos[$bpim]['subprogramas'] ?? [];
        if ($subprogramas !== []) {
            return $subprogramas[$programatico] ?? (string) reset($subprogramas);
        }
        foreach ($this->proyectos as $proyecto) {
            if (isset($proyecto['subprogramas'][$programatico])) {
                return $proyecto['subprogramas'][$programatico];
            }
        }

        return '';
    }

    public function nombreProyecto(string $bpim): string
    {
        return $this->proyectos[$bpim]['nombre'] ?? '';
    }
}
