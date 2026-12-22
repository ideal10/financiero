<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresosDependencia;

use Modules\Presupuesto\EjecucionGastosDependencia\FiltrosDependencia;

/**
 * La ejecución de ingresos por dependencia ya armada: las bases leídas, el
 * total general y las bases que no se pudieron abrir.
 */
final readonly class EjecucionIngresosDependencia
{
    public const string TITULO = 'Ejecución presupuestal de ingresos por dependencia';

    /**
     * @param  list<BaseIngresos>  $bases
     * @param  list<string>  $sinLeer
     */
    public function __construct(public FiltrosDependencia $filtros, public array $bases, public array $sinLeer = [])
    {
    }

    public function total(): ValoresPeriodo
    {
        return array_reduce($this->bases, static fn (ValoresPeriodo $total, BaseIngresos $base): ValoresPeriodo => $total->mas($base->total()), new ValoresPeriodo());
    }

    /**
     * Cuántos rubros van en amarillo.
     */
    public function alertas(): int
    {
        $alertas = 0;
        foreach ($this->bases as $base) {
            foreach ($base->dependencias as $dependencia) {
                $alertas += count(array_filter($dependencia->filas, static fn (FilaDependencia $fila): bool => $fila->esRubro() && $fila->valores->alerta()));
            }
        }

        return $alertas;
    }

    /**
     * Los filtros de los encabezados, como los del Excel legacy, y las
     * fuentes si se eligieron.
     *
     * @return array<string, string>
     */
    public function descripcionFiltros(): array
    {
        $f = $this->filtros;
        $fecha = static fn (string $iso): string => implode('/', array_reverse(explode('-', $iso)));
        $nombresBases = [];
        $nombresDependencias = [];
        foreach ($this->bases as $base) {
            $nombresBases[$base->codigo] = $base->codigo.' - '.$base->nombre;
            foreach ($base->dependencias as $dependencia) {
                $nombresDependencias[$dependencia->codigo] = $dependencia->codigo.' - '.$dependencia->nombre;
            }
        }
        $lista = static fn (array $codigos, array $nombres = [], string $vacio = 'Todo'): string => $codigos === []
            ? $vacio
            : implode(', ', array_map(static fn (string $codigo): string => $nombres[$codigo] ?? $codigo, $codigos));

        return [
            'Fecha' => 'Desde '.$fecha($f->fechaInicial).' hasta '.$fecha($f->fechaFinal),
            'Situación' => $f->medioPago === '' ? 'Todo' : $f->medioPago,
            'Secciones' => $lista($f->secciones, $nombresBases),
            'Dependencias' => $lista($f->dependencias, $nombresDependencias),
            'Vigencias del gasto' => $lista($f->vigenciasGasto),
            'Clasificadores' => $lista($f->clasificadores, [], 'Ninguno'),
            ...($f->fuentes === [] ? [] : ['Fuentes' => $lista($f->fuentes)]),
        ];
    }

    public function nombreArchivo(string $extension, string $tipo = ''): string
    {
        return 'ejecucion_ingresos_dependencia'.($tipo === '' ? '' : '_'.$tipo).'_'.$this->filtros->fechaInicial.'_'.$this->filtros->fechaFinal.'.'.$extension;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'bases' => array_map(static fn (BaseIngresos $base): array => $base->toArray(), $this->bases),
            'total' => $this->total()->pantalla(),
            'alertas' => $this->alertas(),
            'sin_leer' => $this->sinLeer,
        ];
    }
}
