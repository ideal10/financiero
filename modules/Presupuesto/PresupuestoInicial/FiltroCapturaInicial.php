<?php

declare(strict_types=1);

namespace Modules\Presupuesto\PresupuestoInicial;

/**
 * Lo que se está capturando en Inicial de ingresos o de gastos: la
 * dependencia (sección presupuestal), la vigencia, la vigencia del gasto y la
 * situación de fondos (medio de pago CSF o SSF). Cada valor de
 * `ccpetinicialing` / `ccpetinicialgastosfun` es de una combinación de los
 * cuatro.
 */
final readonly class FiltroCapturaInicial
{
    public const array MEDIOS_PAGO = ['CSF' => 'Con situación de fondos', 'SSF' => 'Sin situación de fondos'];

    public function __construct(
        public string $dependencia,
        public string $vigencia,
        public string $vigenciaGasto,
        public string $medioPago,
    ) {
    }

    /**
     * El filtro como lo envía la pantalla (`dependencia`, `vigencia`,
     * `vigencia_gasto`, `medio_pago`).
     *
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidCapturaInicial
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key, int $length): string => mb_substr(trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : ''), 0, $length);
        $filtro = new self($text('dependencia', 5), $text('vigencia', 4), $text('vigencia_gasto', 50), $text('medio_pago', 3));

        $errores = [];
        if ($filtro->dependencia === '') {
            $errores['dependencia'] = ['Seleccione la dependencia.'];
        }
        if (preg_match('/^\d{4}$/', $filtro->vigencia) !== 1) {
            $errores['vigencia'] = ['Seleccione la vigencia.'];
        }
        if ($filtro->vigenciaGasto === '') {
            $errores['vigencia_gasto'] = ['Seleccione la vigencia del gasto.'];
        }
        if (! isset(self::MEDIOS_PAGO[$filtro->medioPago])) {
            $errores['medio_pago'] = ['Seleccione la situación de fondos.'];
        }
        if ($errores !== []) {
            throw new InvalidCapturaInicial('Complete la dependencia, la vigencia, la vigencia del gasto y la situación de fondos.', $errores);
        }

        return $filtro;
    }
}
