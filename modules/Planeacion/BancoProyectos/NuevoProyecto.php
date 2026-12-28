<?php

declare(strict_types=1);

namespace Modules\Planeacion\BancoProyectos;

use DateTimeImmutable;

/**
 * Lo que se escribió en el formulario del banco, ya revisado. Lo que depende de
 * la base (que el programa, la meta o la dependencia existan) lo revisa
 * BancoProyectosRecorder, que además saca de allí el sector y el subprograma.
 */
final readonly class NuevoProyecto
{
    private const int BPIN_MINIMO = 13;

    /**
     * @param  array<string, array<string, mixed>>  $recursos  los de NuevosRecursos::fromInput()
     * @param  list<array{indicador: string, descripcion: string}>  $actividades
     *
     * @throws InvalidProyecto
     */
    public function __construct(
        public string $bpin,
        public string $objeto,
        public string $fecha,
        public int $responsable,
        public Viabilidad $viabilidad,
        public int $plan,
        public string $programa,
        public string $seccion,
        public string $dependencia,
        public array $recursos,
        public array $actividades = [],
    ) {
        $dia = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        foreach ([
            'objeto' => [$objeto !== '', 'Escriba el nombre del proyecto.'],
            'bpin' => [mb_strlen($bpin) >= self::BPIN_MINIMO, 'El código BPIN debe tener '.self::BPIN_MINIMO.' caracteres o más.'],
            'fecha' => [$dia !== false && $dia->format('Y-m-d') === $fecha, 'Escriba la fecha de registro.'],
            'responsable' => [$responsable > 0, 'Elija el responsable.'],
            'plan' => [$plan > 0, 'Elija el plan de desarrollo.'],
            'programa' => [$programa !== '', 'Elija el programa.'],
            'seccion' => [$seccion !== '', 'Elija la sección presupuestal.'],
            'dependencia' => [$dependencia !== '', 'Elija la dependencia.'],
            'recursos' => [$recursos !== [], 'Agregue al menos una fuente a una meta.'],
        ] as $campo => [$valido, $mensaje]) {
            if (! $valido) {
                throw new InvalidProyecto($mensaje, $campo);
            }
        }
        foreach ($actividades as $actividad) {
            if ($actividad['descripcion'] === '' || $actividad['indicador'] === '') {
                throw new InvalidProyecto("Hay una actividad vacía en el indicador {$actividad['indicador']}.", 'actividades');
            }
        }
    }

    /**
     * @param  array<array-key, mixed>  $input  bpin, objeto, fecha, responsable, viabilidad, plan, programa, seccion, dependencia, recursos y actividades
     *
     * @throws InvalidProyecto
     */
    public static function fromInput(array $input): self
    {
        // En una sola línea, como siempre se guardaron.
        $texto = static fn (array $origen, string $campo): string => is_scalar($origen[$campo] ?? null) ? trim((string) preg_replace('/\s+/u', ' ', (string) $origen[$campo])) : '';
        $filas = static fn (string $campo): array => array_values(is_array($input[$campo] ?? null) ? $input[$campo] : []);

        return new self(
            $texto($input, 'bpin'),
            $texto($input, 'objeto'),
            $texto($input, 'fecha'),
            (int) $texto($input, 'responsable'),
            Viabilidad::tryFrom($texto($input, 'viabilidad')) ?? throw new InvalidProyecto('Elija el estado del proyecto.', 'viabilidad'),
            (int) $texto($input, 'plan'),
            $texto($input, 'programa'),
            $texto($input, 'seccion'),
            $texto($input, 'dependencia'),
            NuevosRecursos::fromInput($filas('recursos')),
            array_map(static fn (array $fila): array => ['indicador' => $texto($fila, 'indicador'), 'descripcion' => $texto($fila, 'descripcion')], array_values(array_filter($filas('actividades'), is_array(...)))),
        );
    }
}
