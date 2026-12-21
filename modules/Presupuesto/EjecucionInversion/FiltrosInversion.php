<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionInversion;

use Modules\Presupuesto\EjecucionGastos\FilaEjecucion;
use Modules\Presupuesto\EjecucionGastos\FiltrosEjecucion;
use Modules\Presupuesto\EjecucionGastos\InvalidEjecucionGastos;
use Modules\Presupuesto\EjecucionGastos\Movimiento;

/**
 * Los filtros de la ejecución de inversión, como los de
 * ccp-ejecucionpresupuestal-inv: los de la ejecución general sin el tipo de
 * gasto (siempre 2.3) ni el clasificador, más los sectores, programas,
 * subprogramas y productos elegidos y el nivel hasta el que se muestra el
 * árbol.
 *
 * Los clasificadores filtran por el inicio del programático: dentro de un
 * mismo clasificador basta con uno (sector 12 o 22), entre clasificadores
 * deben cumplirse todos (sector 12 y programa 1206), como la legacy. El
 * subprograma va como programa más subprograma (`12060800`) y se compara con
 * el del proyecto; la legacy no lo aplicaba (solo acotaba la lista de
 * productos).
 */
final readonly class FiltrosInversion
{
    /** Los niveles del árbol que se pueden elegir, del más general al más específico. */
    public const array NIVELES = [
        1 => FilaEjecucion::SECTOR,
        2 => FilaEjecucion::PROGRAMA,
        3 => FilaEjecucion::SUBPROGRAMA,
        4 => FilaEjecucion::PRODUCTO,
        5 => FilaEjecucion::PROGRAMATICO,
    ];

    /** Cuántos dígitos tiene el código de cada clasificador. */
    private const array DIGITOS = ['sectores' => 2, 'programas' => 4, 'subprogramas' => 8, 'productos' => 7];

    /**
     * @param  list<string>  $sectores
     * @param  list<string>  $programas
     * @param  list<string>  $subprogramas  programa más subprograma (`12060800`)
     * @param  list<string>  $productos
     * @param  int  $nivel  0 todos (hasta el proyecto), o una llave de NIVELES
     */
    public function __construct(
        public FiltrosEjecucion $ejecucion,
        public array $sectores = [],
        public array $programas = [],
        public array $subprogramas = [],
        public array $productos = [],
        public int $nivel = 0,
    ) {
    }

    /**
     * Los filtros del formulario: los de FiltrosEjecucion::desde() más
     * `sectores[]`, `programas[]`, `subprogramas[]`, `productos[]` y `nivel`.
     *
     * @param  array<string, mixed>  $entrada
     *
     * @throws InvalidEjecucionGastos
     */
    public static function desde(array $entrada): self
    {
        $errores = [];
        try {
            $ejecucion = FiltrosEjecucion::desde(['tipo_gasto' => '2.3', 'clasificador' => ''] + $entrada);
        } catch (InvalidEjecucionGastos $error) {
            $ejecucion = null;
            $errores = $error->errors;
        }
        $codigos = [];
        foreach (self::DIGITOS as $campo => $digitos) {
            $codigos[$campo] = [];
            foreach (is_array($entrada[$campo] ?? null) ? $entrada[$campo] : [] as $codigo) {
                $codigo = is_scalar($codigo) ? trim((string) $codigo) : '';
                if ($codigo === '') {
                    continue;
                }
                if (preg_match('/^\d{'.$digitos.'}$/', $codigo) !== 1) {
                    $errores[$campo][] = 'Uno de los códigos no es válido.';

                    continue;
                }
                $codigos[$campo][] = $codigo;
            }
        }
        $nivel = is_scalar($entrada['nivel'] ?? null) ? trim((string) $entrada['nivel']) : '';
        if ($nivel !== '' && $nivel !== '0' && ! in_array($nivel, array_map('strval', array_keys(self::NIVELES)), true)) {
            $errores['nivel'][] = 'El nivel no es válido.';
        }
        if ($errores !== [] || $ejecucion === null) {
            throw new InvalidEjecucionGastos('Revise los filtros.', $errores);
        }

        return new self(
            $ejecucion,
            array_values(array_unique($codigos['sectores'])),
            array_values(array_unique($codigos['programas'])),
            array_values(array_unique($codigos['subprogramas'])),
            array_values(array_unique($codigos['productos'])),
            (int) $nivel,
        );
    }

    /**
     * Si un movimiento de inversión entra con los clasificadores elegidos.
     *
     * @param  string  $subprograma  el subprograma del proyecto del movimiento ('' si no tiene)
     */
    public function incluye(Movimiento $movimiento, string $subprograma): bool
    {
        $programatico = $movimiento->programatico;
        $empieza = static fn (array $codigos): bool => $codigos === []
            || array_any($codigos, static fn (string $codigo): bool => str_starts_with($programatico, $codigo));

        return $empieza($this->sectores)
            && $empieza($this->programas)
            && $empieza($this->productos)
            && ($this->subprogramas === [] || ($subprograma !== '' && in_array(substr($programatico, 0, 4).$subprograma, $this->subprogramas, true)));
    }

    /**
     * El nivel de una fila del árbol: 1 sector … 5 programático, 6 proyecto.
     */
    public static function rango(FilaEjecucion $fila): int
    {
        $rango = array_search($fila->nivel, self::NIVELES, true);

        return $rango === false ? 6 : $rango;
    }

    /**
     * @return array{sectores: list<string>, programas: list<string>, subprogramas: list<string>, productos: list<string>, nivel: int}
     */
    public function clasificadores(): array
    {
        return [
            'sectores' => $this->sectores,
            'programas' => $this->programas,
            'subprogramas' => $this->subprogramas,
            'productos' => $this->productos,
            'nivel' => $this->nivel,
        ];
    }
}
