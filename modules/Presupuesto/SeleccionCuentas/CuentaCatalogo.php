<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SeleccionCuentas;

/**
 * Una cuenta del catálogo como la ve la dependencia: de agrupación (A) o de
 * captura (C), y si es un auxiliar, su código y nombre propios.
 */
final readonly class CuentaCatalogo
{
    public function __construct(
        public string $codigo,
        public string $codigoAuxiliar,
        public string $nombre,
        public string $nombreAuxiliar,
        public string $tipo,
        public int $nivel,
        public bool $seleccionada = false,
        public int $auxiliares = 0,
    ) {
    }

    public static function fromRow(object $fila): self
    {
        return new self(
            (string) $fila->codigo,
            (string) ($fila->codigo_auxiliar ?? ''),
            (string) $fila->nombre,
            (string) ($fila->nombre_auxiliar ?? ''),
            (string) $fila->tipo,
            (int) $fila->nivel,
        );
    }

    /** El código como se usa en los rubros: con "-auxiliar" si es un auxiliar. */
    public function rubro(): string
    {
        return $this->codigoAuxiliar === '' ? $this->codigo : $this->codigo.'-'.$this->codigoAuxiliar;
    }

    /** El nombre como lo mostraba la legacy: "cuenta - auxiliar". */
    public function nombreCompleto(): string
    {
        return $this->codigoAuxiliar === '' ? $this->nombre : $this->nombre.' - '.$this->nombreAuxiliar;
    }

    public function esCaptura(): bool
    {
        return $this->tipo === 'C';
    }

    public function esAuxiliar(): bool
    {
        return $this->codigoAuxiliar !== '';
    }

    public function con(bool $seleccionada, int $auxiliares): self
    {
        return new self($this->codigo, $this->codigoAuxiliar, $this->nombre, $this->nombreAuxiliar, $this->tipo, $this->nivel, $seleccionada, $auxiliares);
    }

    /**
     * @return array{rubro: string, codigo: string, codigo_auxiliar: string, nombre: string, nombre_auxiliar: string, tipo: string, nivel: int, seleccionada: bool, auxiliares: int}
     */
    public function toArray(): array
    {
        return [
            'rubro' => $this->rubro(),
            'codigo' => $this->codigo,
            'codigo_auxiliar' => $this->codigoAuxiliar,
            'nombre' => $this->nombreCompleto(),
            'nombre_auxiliar' => $this->nombreAuxiliar,
            'tipo' => $this->tipo,
            'nivel' => $this->nivel,
            'seleccionada' => $this->seleccionada,
            'auxiliares' => $this->auxiliares,
        ];
    }
}
