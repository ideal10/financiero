<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConstitucionCierre;

use Modules\Presupuesto\ActoAdministrativo\TipoActo;

/**
 * Una constitución guardada, con sus líneas (vacías en la búsqueda).
 */
final readonly class Constitucion
{
    /**
     * @param  list<LineaConstitucion>  $lineas
     */
    public function __construct(
        public int $id,
        public TipoConstitucion $tipo,
        public PlazoConstitucion $plazo,
        public int $consecutivo,
        public string $fecha,
        public ?TipoActo $tipoActo,
        public string $numeroActo,
        public string $concepto,
        public string $motivoExtemporanea,
        public string $ordenador,
        public string $ordenadorCargo,
        public string $responsable,
        public string $responsableCargo,
        public float $valor,
        public bool $anulada,
        public string $motivoAnulacion,
        public string $usuario,
        public array $lineas = [],
    ) {
    }

    /**
     * Una fila de `ccpet_cierre_constitucion`, con `usuario` si se leyó.
     *
     * @param  list<LineaConstitucion>  $lineas
     */
    public static function fromRow(object $fila, array $lineas = []): self
    {
        return new self(
            (int) $fila->id,
            TipoConstitucion::from((string) $fila->tipo),
            new PlazoConstitucion((string) $fila->vigencia),
            (int) $fila->consecutivo,
            (string) $fila->fecha,
            TipoActo::tryFrom((int) $fila->tipo_acto),
            (string) $fila->numero_acto,
            (string) $fila->concepto,
            (string) $fila->motivo_extemporanea,
            (string) $fila->ordenador,
            (string) $fila->ordenador_cargo,
            (string) $fila->responsable,
            (string) $fila->responsable_cargo,
            round((float) $fila->valor, 2),
            $fila->estado === 'N',
            (string) $fila->motivo_anulacion,
            (string) ($fila->usuario ?? ''),
            $lineas,
        );
    }

    public function vigencia(): string
    {
        return $this->plazo->vigencia;
    }

    /** "Decreto 004 del 15/01/2026". */
    public function acto(): string
    {
        return ($this->tipoActo?->name === 'Resolucion' ? 'Resolución' : (string) $this->tipoActo?->name).' '.$this->numeroActo.' del '.LineaConstitucion::fecha($this->fecha);
    }

    public function estado(): string
    {
        return $this->anulada ? 'Anulada' : 'Activa';
    }

    /**
     * Lo constituido por clase de gasto y por fuente, de mayor a menor.
     *
     * @return array{clase: array<string, float>, fuente: array<array-key, float>}
     */
    public function resumen(): array
    {
        $resumen = ['clase' => [], 'fuente' => []];
        foreach ($this->lineas as $linea) {
            foreach (['clase' => $linea->clase(), 'fuente' => $linea->fuente] as $grupo => $llave) {
                $resumen[$grupo][$llave] = round(($resumen[$grupo][$llave] ?? 0.0) + $linea->valor, 2);
            }
        }
        arsort($resumen['clase']);
        arsort($resumen['fuente']);

        return $resumen;
    }

    public function nombreArchivo(string $extension): string
    {
        return $this->tipo->archivo().'-'.$this->vigencia().'-'.$this->consecutivo.'.'.$extension;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id, 'vigencia' => $this->vigencia(), 'consecutivo' => $this->consecutivo, 'fecha' => LineaConstitucion::fecha($this->fecha),
            'acto' => $this->acto(), 'concepto' => $this->concepto, 'motivo_extemporanea' => $this->motivoExtemporanea,
            'ordenador' => $this->ordenador, 'ordenador_cargo' => $this->ordenadorCargo, 'responsable' => $this->responsable, 'responsable_cargo' => $this->responsableCargo,
            'valor' => $this->valor, 'anulada' => $this->anulada, 'motivo_anulacion' => $this->motivoAnulacion, 'usuario' => $this->usuario,
            'fenece' => LineaConstitucion::fecha($this->plazo->fenece),
            'lineas' => array_map(static fn (LineaConstitucion $linea): array => $linea->toArray(), $this->lineas),
        ];
    }
}
