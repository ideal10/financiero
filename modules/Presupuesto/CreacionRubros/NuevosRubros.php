<?php

declare(strict_types=1);

namespace Modules\Presupuesto\CreacionRubros;

/**
 * Lo que envía la pantalla al guardar: el tipo y los rubros nuevos, con lo
 * que les falta revisado. Que existan en los catálogos y que no estén ya
 * creados lo revisa CreacionRubrosRecorder.
 */
final readonly class NuevosRubros
{
    /**
     * @param  list<NuevoRubro>  $rubros
     */
    public function __construct(public TipoRubro $tipo, public array $rubros)
    {
    }

    /**
     * @param  array<string, mixed>  $input  tipo y rubros[n][...] (ver NuevoRubro::fromInput())
     *
     * @throws InvalidCreacionRubro
     */
    public static function fromInput(array $input, bool $usaMeta): self
    {
        $tipo = TipoRubro::desde($input['tipo'] ?? null);
        if ($tipo === null) {
            throw new InvalidCreacionRubro('Seleccione el tipo de cuenta.', ['tipo' => ['Seleccione el tipo de cuenta.']]);
        }

        $rubros = [];
        foreach (is_array($input['rubros'] ?? null) ? array_values($input['rubros']) : [] as $fila) {
            $rubros[] = NuevoRubro::fromInput(is_array($fila) ? $fila : []);
        }
        if ($rubros === []) {
            throw new InvalidCreacionRubro('Agregue al menos un rubro.', ['rubros' => ['Agregue al menos un rubro.']]);
        }

        $errores = [];
        $vistos = [];
        foreach ($rubros as $n => $rubro) {
            $deLinea = $rubro->errores($tipo);
            $llave = $rubro->llave($tipo, $usaMeta);
            if (isset($vistos[$llave])) {
                $deLinea[] = 'El rubro está repetido.';
            }
            $vistos[$llave] = true;
            if ($deLinea !== []) {
                $errores['rubros.'.$n] = $deLinea;
            }
        }
        if ($errores !== []) {
            throw new InvalidCreacionRubro('Por favor, revise los rubros.', $errores);
        }

        return new self($tipo, array_map(fn (NuevoRubro $rubro): NuevoRubro => $rubro->paraGuardar($tipo, $usaMeta), $rubros));
    }
}
