<?php

declare(strict_types=1);

namespace Modules\Presupuesto\AuxiliarPresupuestal;

/**
 * El auxiliar de un rubro en un rango de fechas: los documentos que lo
 * mueven, en el orden de la legacy, con sus totales, y el resumen (los
 * totales que la pantalla muestra arriba).
 */
final readonly class AuxiliarPresupuestal
{
    public const string TITULO_GASTOS = 'Auxiliar de gastos';

    public const string TITULO_INGRESOS = 'Auxiliar de ingresos';

    /**
     * @param  list<FilaAuxiliar>  $filas
     * @param  list<array{etiqueta: string, valor: float}>  $resumen
     * @param  array<string, string>  $descripcion  el código del rubro y sus nombres (CatalogoRubros::describir())
     */
    public function __construct(
        public FiltrosAuxiliar $filtros,
        public array $filas,
        public array $resumen,
        public array $descripcion = [],
    ) {
    }

    public function titulo(): string
    {
        return $this->filtros->rubro->esIngreso() ? self::TITULO_INGRESOS : self::TITULO_GASTOS;
    }

    /**
     * El rubro para los encabezados: el código según la parametrización y su
     * nombre.
     */
    public function nombreRubro(): string
    {
        $codigo = $this->descripcion['rubro'] ?? '';
        if ($codigo === '') {
            $rubro = $this->filtros->rubro;
            $codigo = implode('-', array_filter([$rubro->indicador, $rubro->bpin, $rubro->meta, $rubro->cuenta, $rubro->fuente, $rubro->dependencia, $rubro->vigenciaGasto, $rubro->medioPago], fn (string $parte): bool => $parte !== ''));
        }

        return trim($codigo.' '.($this->descripcion['nombre_rubro'] ?? ''));
    }

    public function nombreArchivo(string $extension): string
    {
        $clase = $this->filtros->rubro->esIngreso() ? 'ingresos' : 'gastos';

        return 'auxiliar-'.$clase.'-'.$this->filtros->fechaInicial.'-'.$this->filtros->fechaFinal.'.'.$extension;
    }
}
