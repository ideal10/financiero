<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia;

use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\LineaModificacion;

/**
 * Un rubro de la ejecución por dependencia, con las partes con que la
 * legacy agrupaba (EjecucionCuentasOrdenar::setCuentasValores):
 * - funcionamiento: cuenta, fuente, dependencia, vigencia del gasto y
 *   medio de pago;
 * - inversión: programático, BPIN, meta, fuente, dependencia, vigencia del
 *   gasto y medio de pago.
 * El área no cuenta: la legacy la leía siempre vacía.
 */
final readonly class RubroDependencia
{
    public const string FUNCIONAMIENTO = 'funcionamiento';

    public const string INVERSION = 'inversion';

    public function __construct(
        public string $clase,
        public string $cuenta,
        public string $programatico,
        public string $bpim,
        public string $meta,
        public string $fuente,
        public string $dependencia,
        public string $vigenciaGasto,
        public string $medioPago,
    ) {
    }

    public static function funcionamiento(string $cuenta, string $fuente, string $dependencia, string $vigenciaGasto, string $medioPago): self
    {
        return new self(self::FUNCIONAMIENTO, trim($cuenta), '', '', '', trim($fuente), trim($dependencia), trim($vigenciaGasto), trim($medioPago));
    }

    public static function inversion(string $programatico, string $bpim, string $meta, string $fuente, string $dependencia, string $vigenciaGasto, string $medioPago): self
    {
        $meta = trim($meta);

        return new self(self::INVERSION, '', trim($programatico), trim($bpim), $meta === '0' ? '' : $meta, trim($fuente), trim($dependencia), trim($vigenciaGasto), trim($medioPago));
    }

    /**
     * Un rubro completo como lo escribe original(). Las partes se leen desde
     * los extremos: la cuenta con auxiliar y la meta pueden llevar guiones.
     * Nulo si el código no tiene todas sus partes.
     */
    public static function desdeCodigo(string $codigo): ?self
    {
        $partes = explode('-', trim($codigo));
        $enCuenta = str_contains($partes[0], '.');
        if (count($partes) < ($enCuenta ? 5 : 6)) {
            return null;
        }
        $fin = array_splice($partes, -4);

        return $enCuenta
            ? self::funcionamiento(implode('-', $partes), ...$fin)
            : self::inversion($partes[0], $partes[1], implode('-', array_slice($partes, 2)), ...$fin);
    }

    /** El mismo rubro de inversión, con cualquier meta. */
    public function sinMeta(): self
    {
        return new self($this->clase, $this->cuenta, $this->programatico, $this->bpim, '', $this->fuente, $this->dependencia, $this->vigenciaGasto, $this->medioPago);
    }

    /**
     * El rubro como lo describe CatalogoRubros. Nulo si es de inversión sin
     * BPIN o sin programático, que CatalogoRubros no reconoce como inversión.
     */
    public function linea(): ?LineaModificacion
    {
        if ($this->clase === self::INVERSION && ($this->bpim === '' || $this->programatico === '')) {
            return null;
        }

        return new LineaModificacion($this->dependencia, LineaModificacion::GASTO, '', $this->dependencia, $this->vigenciaGasto, $this->medioPago, $this->cuenta, $this->fuente, $this->bpim, $this->programatico, $this->meta, 0.0);
    }

    /**
     * El código que muestra la ejecución de gastos por dependencia: con las
     * partes que la entidad haya configurado.
     */
    public function codigo(CatalogoRubros $rubros): string
    {
        $linea = $this->linea();

        return $linea === null ? $this->original() : $rubros->codigoGasto($linea);
    }

    public function llave(): string
    {
        return implode('|', [$this->clase, $this->cuenta, $this->programatico, $this->bpim, $this->meta, $this->fuente, $this->dependencia, $this->vigenciaGasto, $this->medioPago]);
    }

    /**
     * El código con que se compara el rango de rubros: la cuenta, o el
     * programático con puntos (`45.99.031.00`), como `formatCodigo()` de la
     * legacy.
     */
    public function codigoRango(): string
    {
        if ($this->clase === self::FUNCIONAMIENTO) {
            return $this->cuenta;
        }
        $partes = [];
        $posicion = 0;
        foreach ([2, 2, 3, 3] as $largo) {
            $partes[] = substr($this->programatico, $posicion, $largo);
            $posicion += $largo;
        }

        return implode('.', $partes);
    }

    /**
     * El rubro completo, como lo copiaba la legacy y lo leen el auxiliar de
     * gastos y los clasificadores: `cuenta-fuente-dependencia-vigencia-medio`
     * o `programatico-bpin[-meta]-fuente-dependencia-vigencia-medio`.
     */
    public function original(): string
    {
        if ($this->clase === self::FUNCIONAMIENTO) {
            return implode('-', [$this->cuenta, $this->fuente, $this->dependencia, $this->vigenciaGasto, $this->medioPago]);
        }

        return implode('-', array_merge(
            [$this->programatico, $this->bpim],
            $this->meta === '' ? [] : [$this->meta],
            [$this->fuente, $this->dependencia, $this->vigenciaGasto, $this->medioPago],
        ));
    }
}
