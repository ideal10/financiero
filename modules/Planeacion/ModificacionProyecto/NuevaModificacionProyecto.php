<?php

declare(strict_types=1);

namespace Modules\Planeacion\ModificacionProyecto;

use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\TipoModificacion;

/**
 * Los rubros de la modificación de un acto de Planeación como los envía la
 * pantalla. Solo hay rubros de inversión: en una adición o una reducción todos
 * son gasto; en un traslado, crédito o contracrédito. Un rubro va una sola vez.
 */
final readonly class NuevaModificacionProyecto
{
    /** La vigencia del gasto de los rubros del banco: la actual. */
    public const string VIGENCIA_GASTO = '1';

    /**
     * @param  list<LineaModificacion>  $lineas
     */
    public function __construct(public TipoModificacion $tipo, public int $acto, public array $lineas, public bool $finalizar)
    {
    }

    /**
     * @param  array<array-key, mixed>  $input  tipo, acto, finalizar y lineas (tipo, dependencia, medio_pago, fuente, bpin, indicador, meta y valor)
     *
     * @throws InvalidModificacion con los errores de cada línea en detalle.<n>
     */
    public static function fromInput(array $input): self
    {
        $tipo = TipoModificacion::desde($input['tipo'] ?? null);
        if ($tipo === null) {
            throw new InvalidModificacion('Seleccione el tipo de modificación.');
        }
        $acto = is_numeric($input['acto'] ?? null) ? (int) $input['acto'] : 0;
        if ($acto < 1) {
            throw new InvalidModificacion('Seleccione el acto administrativo.');
        }

        $lineas = [];
        $errores = [];
        $vistos = [];
        foreach (array_values(array_filter(is_array($input['lineas'] ?? null) ? $input['lineas'] : [], is_array(...))) as $n => $datos) {
            $linea = LineaModificacion::fromInput([
                ...$datos,
                'tipo' => $tipo === TipoModificacion::Traslado ? $datos['tipo'] ?? '' : LineaModificacion::GASTO,
                'tipo_gasto' => '3', 'vigencia_gasto' => self::VIGENCIA_GASTO, 'cuenta' => '', 'seccion' => '',
            ]);
            $error = match (true) {
                ! in_array($linea->tipo, $tipo === TipoModificacion::Traslado ? LineaModificacion::TIPOS[$tipo->value] : [LineaModificacion::GASTO], true) => 'Indique si el rubro es crédito o contracrédito.',
                ! $linea->esInversion() || $linea->fuente === '' || $linea->dependencia === '' || ! in_array($linea->medioPago, ['CSF', 'SSF'], true) => 'El rubro está incompleto.',
                isset($vistos[$linea->llaveRubro()]) => 'El rubro está repetido: déjelo en una sola línea.',
                $linea->valor <= 0 => 'El valor debe ser mayor que cero.',
                default => null,
            };
            if ($error !== null) {
                $errores["detalle.{$n}"] = [$error];
            }
            $vistos[$linea->llaveRubro()] = true;
            $lineas[] = $linea;
        }
        if ($errores !== []) {
            throw new InvalidModificacion('Revise los rubros: '.lcfirst(reset($errores)[0]), $errores);
        }

        return new self($tipo, $acto, $lineas, filter_var($input['finalizar'] ?? false, FILTER_VALIDATE_BOOL));
    }

    /**
     * Lo que suman los rubros de cada lado: todos en uno para una adición o
     * una reducción; créditos y contracréditos aparte en un traslado.
     *
     * @param  list<LineaModificacion>  $lineas
     * @return array<string, float>  el nombre del lado => su total
     */
    public static function totales(TipoModificacion $tipo, array $lineas): array
    {
        if ($tipo !== TipoModificacion::Traslado) {
            return ['rubros' => round(array_sum(array_map(static fn (LineaModificacion $linea): float => $linea->valor, $lineas)), 2)];
        }

        return [
            'créditos' => round(array_sum(array_map(static fn (LineaModificacion $linea): float => $linea->credito(), $lineas)), 2),
            'contracréditos' => round(array_sum(array_map(static fn (LineaModificacion $linea): float => $linea->contracredito(), $lineas)), 2),
        ];
    }
}
