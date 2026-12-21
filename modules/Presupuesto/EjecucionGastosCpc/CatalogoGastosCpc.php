<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosCpc;

/**
 * Los nombres que necesita el árbol: las cuentas de gastos de la última
 * versión (con su tipo), las fuentes, las dependencias de cada base y los
 * CPC.
 */
final readonly class CatalogoGastosCpc
{
    /**
     * @param  array<string, array{nombre: string, tipo: string}>  $cuentas
     * @param  array<string, string>  $fuentes
     * @param  array<string, array<string, string>>  $secciones  por base y código
     * @param  array<string, string>  $cpc
     */
    public function __construct(
        public array $cuentas = [],
        public array $fuentes = [],
        public array $secciones = [],
        public array $cpc = [],
    ) {
    }

    public function nombreCuenta(string $codigo): string
    {
        return $this->cuentas[$codigo]['nombre'] ?? '';
    }

    /**
     * Si la cuenta es un mayor del catálogo (tipo A).
     */
    public function esMayor(string $codigo): bool
    {
        return ($this->cuentas[$codigo]['tipo'] ?? '') === 'A';
    }

    public function nombreSeccion(string $unidad, string $seccion): string
    {
        return $this->secciones[$unidad][$seccion] ?? $this->secciones[$unidad][ltrim($seccion, '0')] ?? '';
    }
}
