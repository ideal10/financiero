<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

/**
 * Los rubros del acto de Planeación en un momento dado: solo la llave de
 * cada uno (LineaModificacion::llave()) y su valor, que es lo que hace falta
 * para saber después si Planeación los cambió.
 */
final readonly class RevisionPlaneacion
{
    /**
     * @param  array<string, float>  $valores  por llave
     * @param  string  $fecha  cuándo se revisó, Y-m-d H:i:s; vacía en la de ahora
     */
    private function __construct(public array $valores, public string $fecha = '')
    {
    }

    /**
     * @param  list<LineaModificacion>  $lineas
     */
    public static function de(array $lineas): self
    {
        $valores = [];
        foreach ($lineas as $linea) {
            $valores[$linea->llave()] = round(($valores[$linea->llave()] ?? 0.0) + $linea->valor, 2);
        }
        ksort($valores, SORT_STRING);

        return new self($valores);
    }

    public static function fromJson(string $json, string $fecha): self
    {
        $valores = json_decode($json, true);

        return new self(is_array($valores) ? array_map(floatval(...), $valores) : [], $fecha);
    }

    public function toJson(): string
    {
        return json_encode((object) $this->valores, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    /** Identifica estos rubros y valores: si algo cambia, cambia. */
    public function huella(): string
    {
        return sha1(implode("\n", array_map(static fn (string $llave, float $valor): string => $llave.'='.number_format($valor, 2, '.', ''), array_keys($this->valores), $this->valores)));
    }
}
