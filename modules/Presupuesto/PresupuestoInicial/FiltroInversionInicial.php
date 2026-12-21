<?php

declare(strict_types=1);

namespace Modules\Presupuesto\PresupuestoInicial;

/**
 * Lo que se consulta en Inicial de inversión: el plan de desarrollo
 * territorial (`plan_pdt`), la vigencia y, si se eligen, la sección
 * presupuestal (unidad ejecutora, `plan_banco_proyectos.seccion`) y la
 * dependencia (`plan_banco_proyectos.dependencia`) de los proyectos.
 */
final readonly class FiltroInversionInicial
{
    public function __construct(
        public int $pdt,
        public string $vigencia,
        public string $seccion = '',
        public string $dependencia = '',
    ) {
    }

    /**
     * El filtro como lo envía la pantalla (`pdt`, `vigencia`, `seccion`,
     * `dependencia`).
     *
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidCapturaInicial
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key, int $length): string => mb_substr(trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : ''), 0, $length);
        $pdt = $text('pdt', 11);
        $filtro = new self(ctype_digit($pdt) ? (int) $pdt : 0, $text('vigencia', 4), $text('seccion', 5), $text('dependencia', 5));

        $errores = [];
        if ($filtro->pdt === 0) {
            $errores['pdt'] = ['Seleccione el plan de desarrollo.'];
        }
        if (preg_match('/^\d{4}$/', $filtro->vigencia) !== 1) {
            $errores['vigencia'] = ['Seleccione la vigencia.'];
        }
        if ($errores !== []) {
            throw new InvalidCapturaInicial('Seleccione el plan de desarrollo y la vigencia.', $errores);
        }

        return $filtro;
    }
}
