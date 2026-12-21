<?php

declare(strict_types=1);

namespace Modules\Presupuesto\PresupuestoInicial;

/**
 * El valor inicial de una cuenta y una fuente, como lo guardan Inicial de
 * ingresos y de gastos. La cuenta es el código de las cuentas seleccionadas
 * de la dependencia, con su auxiliar ("1.1.01.02.201-01") si lo tiene. Solo
 * ingresos lleva atributos CUIPO.
 */
final readonly class ValorInicial
{
    public function __construct(
        public FiltroCapturaInicial $filtro,
        public string $cuenta,
        public string $fuente,
        public float $valor,
        public ?AtributosIngreso $atributos = null,
    ) {
    }

    /**
     * Lo que envía la pantalla: el filtro, `cuenta`, `fuente`, `valor` (sin
     * separadores de miles) y, con $conAtributos, los atributos.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidCapturaInicial
     */
    public static function fromInput(array $input, bool $conAtributos): self
    {
        $filtro = FiltroCapturaInicial::fromInput($input);
        $text = fn (string $key, int $length): string => mb_substr(trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : ''), 0, $length);
        $errores = [];

        $cuenta = $text('cuenta', 45);
        if ($cuenta === '') {
            $errores['cuenta'] = ['Seleccione la cuenta.'];
        }
        $fuente = $text('fuente', 45);
        if ($fuente === '') {
            $errores['fuente'] = ['Seleccione la fuente.'];
        }
        $valor = str_replace(',', '', $text('valor', 30));
        if (! is_numeric($valor) || (float) $valor < 0 || ! is_finite((float) $valor)) {
            $errores['valor'] = ['Escriba un valor igual o mayor que cero.'];
        }
        $atributos = $conAtributos ? AtributosIngreso::fromInput($input, $errores) : null;

        if ($errores !== []) {
            throw new InvalidCapturaInicial('Revise los campos marcados.', $errores);
        }

        return new self($filtro, $cuenta, $fuente, round((float) $valor, 2), $atributos);
    }
}
