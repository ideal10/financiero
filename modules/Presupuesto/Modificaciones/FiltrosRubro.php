<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

/**
 * Los filtros del buscador de rubros de la modificación, los mismos que
 * ofrece la solicitud de CDP: dependencia, vigencia del gasto y medio de
 * pago para todos los rubros, y sector, programa y producto (el comienzo
 * del indicador, de 2, 4 y 7 caracteres) para los de inversión. La
 * solicitud de CDP limita además los de gastos por el comienzo de la cuenta
 * (conCuenta()). Un filtro vacío no filtra.
 */
final readonly class FiltrosRubro
{
    public const array MEDIOS_PAGO = ['CSF', 'SSF'];

    public function __construct(
        public string $dependencia = '',
        public string $vigenciaGasto = '',
        public string $medioPago = '',
        public string $sector = '',
        public string $programa = '',
        public string $producto = '',
        public string $cuenta = '',
    ) {
    }

    /**
     * Los mismos filtros, solo con los rubros de gastos cuya cuenta empieza
     * por ese código (2.1.2). Lo que no es un código de cuenta se ignora.
     */
    public function conCuenta(string $cuenta): self
    {
        return new self(
            $this->dependencia,
            $this->vigenciaGasto,
            $this->medioPago,
            $this->sector,
            $this->programa,
            $this->producto,
            preg_match('/^\d+(\.\d+)*$/', $cuenta) === 1 ? $cuenta : '',
        );
    }

    /**
     * Lee dependencia, vigencia_gasto, medio_pago, sector, programa y
     * producto. Un medio de pago que no es CSF ni SSF se ignora.
     *
     * @param  array<string, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $texto = static fn (string $clave, int $largo): string => mb_substr(trim((string) ($input[$clave] ?? '')), 0, $largo);
        $medio = strtoupper($texto('medio_pago', 3));

        return new self(
            $texto('dependencia', 5),
            $texto('vigencia_gasto', 5),
            in_array($medio, self::MEDIOS_PAGO, true) ? $medio : '',
            $texto('sector', 2),
            $texto('programa', 4),
            $texto('producto', 7),
        );
    }
}
