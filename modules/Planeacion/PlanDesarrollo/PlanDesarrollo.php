<?php

declare(strict_types=1);

namespace Modules\Planeacion\PlanDesarrollo;

use DateTimeImmutable;

/**
 * Un plan de desarrollo territorial (`plan_pdt`). De él dependen las líneas
 * estratégicas, el plan indicativo y el banco de proyectos.
 */
final readonly class PlanDesarrollo
{
    public const int LARGO_NOMBRE = 100;

    /** Lo que cabe en una columna `text`, en bytes. */
    private const int BYTES_TEXTO = 65535;

    /**
     * @param  string  $fechaInicio  Y-m-d
     * @param  string  $fechaFinal  Y-m-d
     * @param  list<string>  $objetivos
     */
    public function __construct(
        public string $nombre,
        public int $periodoId,
        public string $mandatario,
        public string $fechaInicio,
        public string $fechaFinal,
        public string $vision,
        public array $objetivos,
        public bool $activo = true,
    ) {
    }

    /**
     * El nombre y la visión se guardan en mayúsculas y sin saltos de línea; los
     * objetivos y el mandatario, como se escriben. El estado se cambia aparte.
     *
     * @param  array<string, mixed>  $entrada
     *
     * @throws InvalidPlanDesarrollo
     */
    public static function fromInput(array $entrada): self
    {
        $texto = static fn (string $campo): string => is_scalar($entrada[$campo] ?? null)
            ? trim((string) preg_replace('/\s+/u', ' ', (string) $entrada[$campo])) : '';

        $nombre = mb_strtoupper($texto('nombre'));
        if ($nombre === '') {
            throw new InvalidPlanDesarrollo('Escriba el nombre del plan de desarrollo.', 'nombre');
        }
        if (mb_strlen($nombre) > self::LARGO_NOMBRE) {
            throw new InvalidPlanDesarrollo('El nombre no puede pasar de '.self::LARGO_NOMBRE.' caracteres.', 'nombre');
        }
        $periodoId = (int) $texto('periodo');
        if ($periodoId <= 0) {
            throw new InvalidPlanDesarrollo('Elija el periodo de gobierno.', 'periodo');
        }
        $mandatario = $texto('mandatario');
        if ($mandatario === '') {
            throw new InvalidPlanDesarrollo('Escriba el nombre del mandatario electo.', 'mandatario');
        }
        self::validarLargo($mandatario, 'El nombre del mandatario', 'mandatario');

        foreach (['fecha_inicio' => 'La fecha de inicio', 'fecha_final' => 'La fecha de fin'] as $campo => $etiqueta) {
            $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $texto($campo));
            if ($fecha === false || $fecha->format('Y-m-d') !== $texto($campo)) {
                throw new InvalidPlanDesarrollo("{$etiqueta} no es válida.", $campo);
            }
        }
        if ($texto('fecha_inicio') > $texto('fecha_final')) {
            throw new InvalidPlanDesarrollo('La fecha de fin no puede ser anterior a la de inicio.', 'fecha_final');
        }

        $vision = mb_strtoupper($texto('vision'));
        if ($vision === '') {
            throw new InvalidPlanDesarrollo('Escriba la visión.', 'vision');
        }
        self::validarLargo($vision, 'La visión', 'vision');

        $objetivos = self::limpiar(is_array($entrada['objetivos'] ?? null) ? $entrada['objetivos'] : []);
        if ($objetivos === []) {
            throw new InvalidPlanDesarrollo('Agregue al menos un objetivo.', 'objetivos');
        }
        self::validarLargo(self::codificar($objetivos), 'El texto de los objetivos', 'objetivos');

        return new self($nombre, $periodoId, $mandatario, $texto('fecha_inicio'), $texto('fecha_final'), $vision, $objetivos);
    }

    public static function fromRow(object $fila): self
    {
        return new self(
            (string) $fila->nombre_pdt,
            (int) $fila->periodo_gobierno_id,
            (string) $fila->nombre_mandatario,
            (string) $fila->fecha_inicio,
            (string) $fila->fecha_final,
            (string) $fila->vision,
            self::leerObjetivos((string) $fila->objetivos),
            $fila->estado === 'S',
        );
    }

    /**
     * Se guardan como una lista JSON. Un plan anterior los guardó como un solo
     * texto: es un objetivo, porque sus comas son del texto y no lo separan.
     *
     * @return list<string>
     */
    public static function leerObjetivos(string $guardado): array
    {
        $lista = json_decode($guardado, true);

        return self::limpiar(is_array($lista) ? $lista : [$guardado]);
    }

    /**
     * @param  array<mixed>  $objetivos
     * @return list<string>
     */
    private static function limpiar(array $objetivos): array
    {
        $textos = array_map(static fn (mixed $objetivo): string => is_scalar($objetivo) ? trim((string) $objetivo) : '', $objetivos);

        return array_values(array_filter($textos, static fn (string $objetivo): bool => $objetivo !== ''));
    }

    /**
     * @param  list<string>  $objetivos
     */
    private static function codificar(array $objetivos): string
    {
        return json_encode($objetivos, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    }

    /**
     * La base recorta sin avisar lo que no cabe.
     */
    private static function validarLargo(string $texto, string $etiqueta, string $campo): void
    {
        if (strlen($texto) > self::BYTES_TEXTO) {
            throw new InvalidPlanDesarrollo("{$etiqueta} es demasiado largo para guardarse completo.", $campo);
        }
    }

    public function conEstado(bool $activo): self
    {
        return new self($this->nombre, $this->periodoId, $this->mandatario, $this->fechaInicio, $this->fechaFinal, $this->vision, $this->objetivos, $activo);
    }

    /**
     * @return array<string, int|string>
     */
    public function columnas(): array
    {
        return [
            'nombre_pdt' => $this->nombre,
            'periodo_gobierno_id' => $this->periodoId,
            'nombre_mandatario' => $this->mandatario,
            'fecha_inicio' => $this->fechaInicio,
            'fecha_final' => $this->fechaFinal,
            'vision' => $this->vision,
            'objetivos' => self::codificar($this->objetivos),
            'estado' => $this->activo ? 'S' : 'N',
        ];
    }

    /**
     * Para la auditoría: etiqueta => valor. Los objetivos van aparte, uno por línea.
     *
     * @return array<string, string>
     */
    public function campos(string $periodo): array
    {
        return [
            'Nombre' => $this->nombre,
            'Periodo de gobierno' => $periodo,
            'Mandatario' => $this->mandatario,
            'Fecha de inicio' => $this->fechaInicio,
            'Fecha de fin' => $this->fechaFinal,
            'Visión' => $this->vision,
            'Estado' => $this->activo ? 'Activo' : 'Inactivo',
        ];
    }

    /**
     * @return array{nombre: string, periodo: int, mandatario: string, fecha_inicio: string, fecha_final: string, vision: string, objetivos: list<string>, estado: string}
     */
    public function toArray(): array
    {
        return [
            'nombre' => $this->nombre,
            'periodo' => $this->periodoId,
            'mandatario' => $this->mandatario,
            'fecha_inicio' => $this->fechaInicio,
            'fecha_final' => $this->fechaFinal,
            'vision' => $this->vision,
            'objetivos' => $this->objetivos,
            'estado' => $this->activo ? 'S' : 'N',
        ];
    }
}
