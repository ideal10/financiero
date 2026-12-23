<?php

declare(strict_types=1);

namespace Modules\Planeacion\LineasEstrategicas;

/**
 * Una línea estratégica (`plan_eje_estrategico`) de un plan de desarrollo. El
 * plan indicativo reparte en ellas sus metas.
 */
final readonly class LineaEstrategica
{
    public const int LARGO_NOMBRE = 100;

    /** `plan_eje_estrategico.prioridad` => nombre; 1 es la mayor. */
    public const array PRIORIDADES = [1 => 'Muy alta', 2 => 'Alta', 3 => 'Media', 4 => 'Baja', 5 => 'Muy baja'];

    /** Lo que cabe en una columna `text`, en bytes. */
    private const int BYTES_TEXTO = 65535;

    /**
     * @param  string  $color  #RRGGBB
     */
    public function __construct(
        public int $planId,
        public string $nombre,
        public string $descripcion,
        public int $prioridad,
        public string $color,
        public bool $activa = true,
    ) {
    }

    /**
     * El nombre y la descripción se guardan en mayúsculas y sin saltos de
     * línea. El estado se cambia aparte.
     *
     * @param  array<string, mixed>  $entrada
     *
     * @throws InvalidLineaEstrategica
     */
    public static function fromInput(array $entrada): self
    {
        $texto = static fn (string $campo): string => is_scalar($entrada[$campo] ?? null)
            ? trim((string) preg_replace('/\s+/u', ' ', (string) $entrada[$campo])) : '';

        if ((int) $texto('plan') <= 0) {
            throw new InvalidLineaEstrategica('Elija el plan de desarrollo.', 'plan');
        }
        $nombre = mb_strtoupper($texto('nombre'));
        if ($nombre === '') {
            throw new InvalidLineaEstrategica('Escriba el nombre de la línea estratégica.', 'nombre');
        }
        if (mb_strlen($nombre) > self::LARGO_NOMBRE) {
            throw new InvalidLineaEstrategica('El nombre no puede pasar de '.self::LARGO_NOMBRE.' caracteres.', 'nombre');
        }
        if (! ctype_digit($texto('prioridad')) || ! isset(self::PRIORIDADES[(int) $texto('prioridad')])) {
            throw new InvalidLineaEstrategica('Elija la prioridad.', 'prioridad');
        }
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $texto('color')) !== 1) {
            throw new InvalidLineaEstrategica('Elija el color con el que se identifica la línea.', 'color');
        }
        $descripcion = mb_strtoupper($texto('descripcion'));
        if ($descripcion === '') {
            throw new InvalidLineaEstrategica('Escriba la descripción.', 'descripcion');
        }
        if (strlen($descripcion) > self::BYTES_TEXTO) {
            throw new InvalidLineaEstrategica('La descripción es demasiado larga para guardarse completa.', 'descripcion');
        }

        return new self((int) $texto('plan'), $nombre, $descripcion, (int) $texto('prioridad'), strtolower($texto('color')));
    }

    /**
     * La pantalla anterior quitaba el "#" del color al guardarlo: aquí lo recupera.
     */
    public static function fromRow(object $fila): self
    {
        $color = strtolower(trim((string) $fila->color_representativo));

        return new self(
            (int) $fila->pdt_id,
            (string) $fila->nombre,
            (string) $fila->descripcion,
            (int) $fila->prioridad,
            preg_match('/^[0-9a-f]{6}$/', $color) === 1 ? '#'.$color : $color,
            $fila->estado === 'S',
        );
    }

    public function conEstado(bool $activa): self
    {
        return new self($this->planId, $this->nombre, $this->descripcion, $this->prioridad, $this->color, $activa);
    }

    public function nombrePrioridad(): string
    {
        return $this->prioridad.' - '.(self::PRIORIDADES[$this->prioridad] ?? 'Sin nombre');
    }

    /**
     * @return array<string, int|string>
     */
    public function columnas(): array
    {
        return [
            'pdt_id' => $this->planId,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
            'prioridad' => $this->prioridad,
            'color_representativo' => $this->color,
            'estado' => $this->activa ? 'S' : 'N',
        ];
    }

    /**
     * Para la auditoría: etiqueta => valor.
     *
     * @return array<string, string>
     */
    public function campos(string $plan): array
    {
        return [
            'Plan de desarrollo' => $plan,
            'Nombre' => $this->nombre,
            'Descripción' => $this->descripcion,
            'Prioridad' => $this->nombrePrioridad(),
            'Color' => $this->color,
            'Estado' => $this->activa ? 'Activa' : 'Inactiva',
        ];
    }

    /**
     * @return array{plan: int, nombre: string, descripcion: string, prioridad: int, color: string, estado: string}
     */
    public function toArray(): array
    {
        return [
            'plan' => $this->planId,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
            'prioridad' => $this->prioridad,
            'color' => $this->color,
            'estado' => $this->activa ? 'S' : 'N',
        ];
    }
}
