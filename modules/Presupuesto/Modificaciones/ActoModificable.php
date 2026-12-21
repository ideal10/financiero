<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

/**
 * Un acto administrativo (`ccpetacuerdos`, o `plan_acuerdos` en Planeación)
 * visto desde sus modificaciones: su valor de adición, reducción y traslado,
 * su estado y el acto de Planeación al que está ligado.
 */
final readonly class ActoModificable
{
    public const string ACTIVO = 'S';

    public const string FINALIZADO = 'F';

    public const string ANULADO = 'N';

    public const array ESTADOS = [self::ACTIVO => 'Activo', self::FINALIZADO => 'Finalizado', self::ANULADO => 'Anulado'];

    public function __construct(
        public int $id,
        public string $consecutivo,
        public string $descripcion,
        public string $fecha,
        public string $vigencia,
        public string $tipo,
        public string $estado,
        public float $adicion,
        public float $reduccion,
        public float $traslado,
        public int $actoPlaneacion = 0,
    ) {
    }

    /**
     * @param  array<string, mixed>|object  $fila
     */
    public static function fromRow(array|object $fila): self
    {
        $fila = (array) $fila;

        return new self(
            (int) $fila['id_acuerdo'],
            (string) $fila['consecutivo'],
            (string) $fila['numero_acuerdo'],
            (string) $fila['fecha'],
            (string) $fila['vigencia'],
            (string) $fila['tipo'],
            (string) $fila['estado'],
            (float) $fila['valoradicion'],
            (float) $fila['valorreduccion'],
            (float) $fila['valortraslado'],
            (int) ($fila['plan_acuerdo_id'] ?? 0),
        );
    }

    public function valor(TipoModificacion $tipo): float
    {
        return match ($tipo) {
            TipoModificacion::Adicion => $this->adicion,
            TipoModificacion::Reduccion => $this->reduccion,
            TipoModificacion::Traslado => $this->traslado,
        };
    }

    public function nombre(): string
    {
        return $this->consecutivo.' - '.$this->descripcion;
    }

    public function nombreEstado(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    public function fechaFormato(): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $this->fecha, $m) === 1 ? "{$m[3]}/{$m[2]}/{$m[1]}" : $this->fecha;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'consecutivo' => $this->consecutivo,
            'descripcion' => $this->descripcion,
            'nombre' => $this->nombre(),
            'fecha' => $this->fecha,
            'fecha_formato' => $this->fechaFormato(),
            'vigencia' => $this->vigencia,
            'estado' => $this->estado,
            'nombre_estado' => $this->nombreEstado(),
            'adicion' => $this->adicion,
            'reduccion' => $this->reduccion,
            'traslado' => $this->traslado,
            'acto_planeacion' => $this->actoPlaneacion,
        ];
    }
}
