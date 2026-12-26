<?php

declare(strict_types=1);

namespace Modules\Planeacion\Documentos;

/**
 * Un recurso de un proyecto: cuánto de una fuente va a una meta de un
 * indicador. Es una fila del banco de proyectos o de una solicitud. Los
 * nombres son solo para mostrar.
 *
 * El banco y el plan indicativo guardan casi todas las metas con un espacio al
 * final ("4.2.3. "): se conserva como está, pero las llaves no lo tienen en
 * cuenta, igual que las comparaciones de la base.
 */
final readonly class Renglon
{
    public function __construct(
        public int $proyecto,
        public string $indicador,
        public string $meta,
        public string $fuente,
        public string $medioPago,
        public float $valor,
        public string $nombreIndicador = '',
        public string $unidad = '',
        public string $nombreMeta = '',
        public string $nombreFuente = '',
        public ?float $programada = null,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  proyecto, indicador, meta, fuente, medio_pago y valor (con o sin comas)
     */
    public static function fromInput(array $input): self
    {
        $texto = static fn (string $campo): string => is_scalar($input[$campo] ?? null) ? trim((string) $input[$campo]) : '';
        $valor = str_replace(',', '', $texto('valor'));
        $meta = is_scalar($input['meta'] ?? null) ? (string) $input['meta'] : '';

        return new self((int) $texto('proyecto'), $texto('indicador'), $meta, $texto('fuente'), $texto('medio_pago'), is_numeric($valor) ? round((float) $valor, 2) : 0.0);
    }

    /** Lo que lo identifica dentro del presupuesto de un proyecto. */
    public function rubro(): string
    {
        return self::llaveRubro($this->indicador, $this->meta, $this->fuente, $this->medioPago);
    }

    /** Presupuesto escribe "0" en los rubros sin meta: es lo mismo que vacía. */
    public static function llaveRubro(string $indicador, string $meta, string $fuente, string $medioPago): string
    {
        return implode('|', array_map(trim(...), [$indicador, trim($meta) === '0' ? '' : $meta, $fuente, $medioPago]));
    }

    /** La llave de un rubro (llaveRubro()) sin su meta. */
    public static function sinMeta(string $llaveRubro): string
    {
        [$indicador, , $fuente, $medioPago] = explode('|', $llaveRubro);

        return self::llaveRubro($indicador, '', $fuente, $medioPago);
    }

    /** Lo que lo identifica dentro de una solicitud. */
    public function llave(): string
    {
        return $this->proyecto.'|'.$this->rubro();
    }

    /** Lo que identifica su meta dentro de una solicitud. */
    public function llaveMeta(): string
    {
        return self::llaveDeMeta($this->proyecto, $this->indicador, $this->meta);
    }

    public static function llaveDeMeta(int $proyecto, string $indicador, string $meta): string
    {
        return implode('|', [$proyecto, trim($indicador), trim($meta)]);
    }

    /** Para un mensaje: "la fuente 1.2.4 (CSF) de la meta 24.1, indicador 240900100". */
    public function describir(): string
    {
        return "la fuente {$this->fuente} ({$this->medioPago}) de la meta ".trim($this->meta).", indicador {$this->indicador}";
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'proyecto' => $this->proyecto,
            'indicador' => $this->indicador,
            'nombre_indicador' => $this->nombreIndicador,
            'unidad' => $this->unidad,
            'meta' => $this->meta,
            'nombre_meta' => $this->nombreMeta,
            'programada' => $this->programada,
            'fuente' => $this->fuente,
            'nombre_fuente' => $this->nombreFuente,
            'medio_pago' => $this->medioPago,
            'valor' => $this->valor,
        ];
    }
}
