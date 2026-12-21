<?php

declare(strict_types=1);

namespace Modules\Presupuesto\PresupuestoInicial;

/**
 * El valor inicial de un rubro de inversión (proyecto, indicador, meta y
 * fuente del plan) en una situación de fondos, con sus atributos CUIPO,
 * como lo envía la pantalla de Inicial de inversión. Que el rubro exista en
 * el plan y que los atributos sean válidos lo revisa InversionInicialRecorder.
 */
final readonly class ValorInversion
{
    public function __construct(
        public int $pdt,
        public string $vigencia,
        public string $bpin,
        public string $indicador,
        public string $meta,
        public string $fuente,
        public string $medioPago,
        public float $valor,
        public string $vigenciaGasto,
        public string $politicaPublica,
        public string $detalleSectorial,
        public string $sectorialGasto,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  pdt, vigencia, bpin, indicador, meta, fuente, medio_pago, valor,
     *                                       vigencia_gasto, politica_publica, detalle_sectorial, sectorial_gasto
     *
     * @throws InvalidCapturaInicial
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key, int $length): string => mb_substr(trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : ''), 0, $length);
        $errores = [];

        $pdt = $text('pdt', 11);
        $vigencia = $text('vigencia', 4);
        if (! ctype_digit($pdt) || preg_match('/^\d{4}$/', $vigencia) !== 1) {
            $errores['vigencia'] = ['Seleccione el plan de desarrollo y la vigencia.'];
        }
        foreach (['bpin' => 'el proyecto', 'indicador' => 'el indicador', 'fuente' => 'la fuente'] as $campo => $nombre) {
            if ($text($campo, 50) === '') {
                $errores[$campo] = ["Falta {$nombre}."];
            }
        }
        $medioPago = $text('medio_pago', 3);
        if (! isset(FiltroCapturaInicial::MEDIOS_PAGO[$medioPago])) {
            $errores['medio_pago'] = ['Seleccione la situación de fondos.'];
        }
        $textoValor = str_replace(',', '', $text('valor', 30));
        $valor = is_numeric($textoValor) ? (float) $textoValor : null;
        if ($valor === null || $valor < 0 || ! is_finite($valor)) {
            $errores['valor'] = ['Escriba un valor mayor o igual a cero.'];
        }
        if ($text('vigencia_gasto', 5) === '') {
            $errores['vigencia_gasto'] = ['Seleccione la vigencia del gasto.'];
        }
        if ($errores !== []) {
            throw new InvalidCapturaInicial('Revise los campos marcados.', $errores);
        }

        return new self(
            (int) $pdt,
            $vigencia,
            $text('bpin', 50),
            $text('indicador', 11),
            $text('meta', 20),
            $text('fuente', 20),
            $medioPago,
            round((float) $valor, 2),
            $text('vigencia_gasto', 5),
            $text('politica_publica', 12) === '' ? AtributosIngreso::SIN_POLITICA : $text('politica_publica', 12),
            $text('detalle_sectorial', 25) === '' ? '0' : $text('detalle_sectorial', 25),
            $text('sectorial_gasto', 25) === '' ? '0' : $text('sectorial_gasto', 25),
        );
    }

    /** La columna del valor en `ccpproyectospresupuesto_presupuesto`. */
    public function columnaValor(): string
    {
        return $this->medioPago === 'CSF' ? 'valorcsf' : 'valorssf';
    }
}
