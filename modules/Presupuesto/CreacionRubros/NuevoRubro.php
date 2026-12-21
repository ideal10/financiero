<?php

declare(strict_types=1);

namespace Modules\Presupuesto\CreacionRubros;

/**
 * Un rubro que se quiere crear: la cuenta CCPET (ingresos o funcionamiento,
 * con su auxiliar si la tiene) o el proyecto (BPIN), su indicador de
 * producto y la meta (inversión), y la fuente, la dependencia, la vigencia
 * del gasto y el medio de pago.
 */
final readonly class NuevoRubro
{
    public const array MEDIOS_PAGO = ['CSF', 'SSF'];

    public function __construct(
        public string $cuenta,
        public string $bpin,
        public string $indicador,
        public string $meta,
        public string $fuente,
        public string $dependencia,
        public string $vigenciaGasto,
        public string $medioPago,
    ) {
    }

    /**
     * Lee cuenta, bpin, indicador, meta, fuente, dependencia, vigencia_gasto
     * y medio_pago, sin espacios a los lados.
     *
     * @param  array<string, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $texto = static fn (string $clave, int $largo): string => mb_substr(trim(is_scalar($input[$clave] ?? null) ? (string) $input[$clave] : ''), 0, $largo);

        return new self(
            $texto('cuenta', 45),
            $texto('bpin', 50),
            $texto('indicador', 11),
            $texto('meta', 20),
            $texto('fuente', 20),
            $texto('dependencia', 5),
            $texto('vigencia_gasto', 5),
            strtoupper($texto('medio_pago', 3)),
        );
    }

    /**
     * Lo que le falta o tiene mal para el tipo, como lo revisaba la pantalla
     * legacy antes de agregarlo (y no el servidor).
     *
     * @return list<string>
     */
    public function errores(TipoRubro $tipo): array
    {
        $errores = [];
        if ($tipo === TipoRubro::Inversion) {
            if ($this->bpin === '') {
                $errores[] = 'Seleccione el proyecto (BPIN).';
            }
            if ($this->indicador === '') {
                $errores[] = 'Seleccione el indicador de producto.';
            }
        } elseif ($this->cuenta === '') {
            $errores[] = 'Seleccione la cuenta.';
        }
        if ($this->fuente === '') {
            $errores[] = 'Seleccione la fuente.';
        }
        if ($this->dependencia === '') {
            $errores[] = 'Seleccione la dependencia.';
        }
        if ($this->vigenciaGasto === '') {
            $errores[] = 'Seleccione la vigencia del gasto.';
        }
        if (! in_array($this->medioPago, self::MEDIOS_PAGO, true)) {
            $errores[] = 'Seleccione el medio de pago (CSF o SSF).';
        }

        return $errores;
    }

    /**
     * Lo que identifica al rubro: dos rubros con la misma llave son el
     * mismo. En inversión la meta solo cuenta si la entidad la maneja.
     */
    public function llave(TipoRubro $tipo, bool $usaMeta): string
    {
        $inicio = $tipo === TipoRubro::Inversion
            ? [$this->bpin, $this->indicador, $usaMeta ? $this->meta : '']
            : [$this->cuenta];

        return implode('|', [...$inicio, $this->fuente, $this->dependencia, $this->vigenciaGasto, $this->medioPago]);
    }

    /**
     * El rubro sin la meta si la entidad no la maneja, como lo guardaba la
     * legacy.
     */
    public function paraGuardar(TipoRubro $tipo, bool $usaMeta): self
    {
        if ($tipo !== TipoRubro::Inversion) {
            return new self($this->cuenta, '', '', '', $this->fuente, $this->dependencia, $this->vigenciaGasto, $this->medioPago);
        }

        return new self('', $this->bpin, $this->indicador, $usaMeta ? $this->meta : '', $this->fuente, $this->dependencia, $this->vigenciaGasto, $this->medioPago);
    }
}
