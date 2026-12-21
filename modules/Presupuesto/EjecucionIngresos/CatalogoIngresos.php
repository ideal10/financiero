<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresos;

/**
 * Los nombres que necesita el árbol: las cuentas de ingresos de la última
 * versión (con su tipo), las fuentes, las dependencias de cada base, los CPC
 * y los clasificadores de las cuentas.
 */
final readonly class CatalogoIngresos
{
    /**
     * @param  array<string, array{nombre: string, tipo: string}>  $cuentas
     * @param  array<string, string>  $fuentes
     * @param  array<string, array<string, string>>  $secciones  por base y código
     * @param  array<string, string>  $cpc
     * @param  array<string, string>  $clasificadores  por "cuenta|código"
     */
    public function __construct(
        public array $cuentas = [],
        public array $fuentes = [],
        public array $secciones = [],
        public array $cpc = [],
        public array $clasificadores = [],
    ) {
    }

    public function nombreCuenta(string $codigo): string
    {
        return $this->cuentas[$codigo]['nombre'] ?? '';
    }

    public function existe(string $codigo): bool
    {
        return isset($this->cuentas[$codigo]);
    }

    public function nombreSeccion(string $unidad, string $seccion): string
    {
        return $this->secciones[$unidad][$seccion] ?? $this->secciones[$unidad][ltrim($seccion, '0')] ?? '';
    }

    public function nombreClasificador(string $cuenta, string $codigo): string
    {
        return $codigo === '' ? '' : ($this->clasificadores[$cuenta.'|'.$codigo] ?? '');
    }
}
