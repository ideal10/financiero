<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

/**
 * Lo que envía la pantalla al guardar una modificación, validado: el tipo,
 * el acto, el acto de Planeación, si se finaliza el acto y los rubros.
 *
 * Reglas, como en la pantalla legacy salvo donde se dice:
 * - el total de ingresos (créditos) debe ser igual al de gastos
 *   (contracréditos); la legacy lo llamaba "diferencia en las fuentes",
 *   pero sumaba las diferencias de todas las fuentes, así que solo miraba
 *   el total;
 * - diferencia deliberada: cada fuente también debe cuadrar, salvo que el
 *   usuario acepte guardarla descuadrada y escriba por qué
 *   (justificacion_fuentes, de LARGO_MINIMO_JUSTIFICACION a
 *   LARGO_MAXIMO_JUSTIFICACION caracteres), que queda en la auditoría;
 * - diferencias deliberadas: cada línea debe tener un valor mayor a cero, un
 *   tipo válido para la modificación, rubro, fuente y medio de pago, y no
 *   puede repetirse (la legacy no lo revisaba en el servidor);
 * - puede venir sin rubros: así se quitan los que el acto tenía guardados,
 *   para anularlo o empezar de cero (ModificacionRecorder exige que antes
 *   hubiera rubros).
 */
final readonly class NuevaModificacion
{
    public const int LARGO_MINIMO_JUSTIFICACION = 10;

    public const int LARGO_MAXIMO_JUSTIFICACION = 300;

    /**
     * @param  ?int  $actoPlaneacion  el acto de Planeación que queda enlazado, 0 para dejarlo sin ninguno, o null si no se envió (se conserva el que tenga)
     * @param  list<LineaModificacion>  $lineas
     * @param  string  $justificacionFuentes  por qué se guarda con fuentes descuadradas; vacía si cuadran
     * @param  string  $huellaPlaneacion  la RevisionPlaneacion::huella() de los rubros de Planeación que el usuario ya revisó; vacía si tiene cambios sin revisar
     */
    public function __construct(
        public TipoModificacion $tipo,
        public int $actoId,
        public ?int $actoPlaneacion,
        public bool $finalizar,
        public array $lineas,
        public string $justificacionFuentes = '',
        public string $huellaPlaneacion = '',
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  modificacion, acto_id, acto_planeacion_id, finalizar, justificacion_fuentes, planeacion_huella y detalle[n][...]
     *
     * @throws InvalidModificacion
     */
    public static function fromInput(array $input): self
    {
        $errores = [];
        $tipo = TipoModificacion::desde($input['modificacion'] ?? null);
        if ($tipo === null) {
            $errores['modificacion'][] = 'Seleccione el tipo de modificación.';
        }
        $actoId = (int) ($input['acto_id'] ?? 0);
        if ($actoId < 1) {
            $errores['acto_id'][] = 'Seleccione el acto administrativo.';
        }

        $lineas = [];
        foreach (is_array($input['detalle'] ?? null) ? array_values($input['detalle']) : [] as $fila) {
            $lineas[] = LineaModificacion::fromInput(is_array($fila) ? $fila : []);
        }
        $vistas = [];
        foreach ($lineas as $n => $linea) {
            $erroresLinea = [];
            if ($tipo !== null && ! in_array($linea->tipo, LineaModificacion::TIPOS[$tipo->value], true)) {
                $erroresLinea[] = 'El tipo de la línea no corresponde a la modificación.';
            }
            if ($linea->seccion === '' || $linea->fuente === '' || ($linea->cuenta === '' && $linea->bpin === '')) {
                $erroresLinea[] = 'Falta el rubro o su fuente.';
            }
            if (! in_array($linea->medioPago, ['CSF', 'SSF'], true)) {
                $erroresLinea[] = 'El medio de pago debe ser CSF o SSF.';
            }
            if ($linea->valor <= 0) {
                $erroresLinea[] = 'El valor debe ser mayor a cero.';
            }
            if (isset($vistas[$linea->llave()])) {
                $erroresLinea[] = 'El rubro está repetido.';
            }
            $vistas[$linea->llave()] = true;
            if ($erroresLinea !== []) {
                $errores['detalle.'.$n] = $erroresLinea;
            }
        }

        $justificacion = trim(preg_replace('/\s+/u', ' ', is_scalar($input['justificacion_fuentes'] ?? null) ? (string) $input['justificacion_fuentes'] : '') ?? '');
        $huella = is_string($input['planeacion_huella'] ?? null) ? $input['planeacion_huella'] : '';
        $modificacion = new self($tipo ?? TipoModificacion::Adicion, $actoId, isset($input['acto_planeacion_id']) ? max(0, (int) $input['acto_planeacion_id']) : null, filter_var($input['finalizar'] ?? false, FILTER_VALIDATE_BOOLEAN), $lineas, huellaPlaneacion: $huella);
        if ($tipo !== null && $lineas !== [] && round($modificacion->totalCredito() - $modificacion->totalContracredito(), 2) != 0.0) {
            $errores['diferencia'][] = $tipo === TipoModificacion::Traslado
                ? 'No puede haber diferencias: el total de créditos debe ser igual al de contracréditos.'
                : 'No puede haber diferencias: el total de ingresos debe ser igual al de gastos.';
        } elseif ($modificacion->fuentesDescuadradas() !== []) {
            $largo = mb_strlen($justificacion);
            if ($largo < self::LARGO_MINIMO_JUSTIFICACION) {
                $errores['fuentes'][] = 'Las fuentes '.implode(', ', $modificacion->fuentesDescuadradas()).' no cuadran: para guardar así, escriba por qué (mínimo '.self::LARGO_MINIMO_JUSTIFICACION.' caracteres).';
            } elseif ($largo > self::LARGO_MAXIMO_JUSTIFICACION) {
                $errores['fuentes'][] = 'La justificación de las fuentes descuadradas no puede pasar de '.self::LARGO_MAXIMO_JUSTIFICACION.' caracteres.';
            } else {
                $modificacion = new self($modificacion->tipo, $modificacion->actoId, $modificacion->actoPlaneacion, $modificacion->finalizar, $lineas, $justificacion, $huella);
            }
        }

        if ($errores !== []) {
            throw new InvalidModificacion('Por favor, revise los campos.', $errores);
        }

        return $modificacion;
    }

    /**
     * Las fuentes cuyo crédito (ingreso) no es igual a su contracrédito
     * (gasto), en el orden en que aparecen.
     *
     * @return list<string>
     */
    public function fuentesDescuadradas(): array
    {
        $diferencias = [];
        foreach ($this->lineas as $linea) {
            $diferencias[$linea->fuente] = ($diferencias[$linea->fuente] ?? 0.0) + $linea->credito() - $linea->contracredito();
        }

        return array_values(array_map('strval', array_keys(array_filter($diferencias, fn (float $diferencia): bool => round($diferencia, 2) != 0.0))));
    }

    public function totalCredito(): float
    {
        return round(array_sum(array_map(fn (LineaModificacion $linea): float => $linea->credito(), $this->lineas)), 2);
    }

    public function totalContracredito(): float
    {
        return round(array_sum(array_map(fn (LineaModificacion $linea): float => $linea->contracredito(), $this->lineas)), 2);
    }
}
