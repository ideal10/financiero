<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ProgramacionContable;

use Modules\Contabilidad\EntradaParametro;

/**
 * Las cuentas de un activo desde una fecha, en un centro de costo y, en la
 * creación, según su disposición.
 */
final readonly class LineaActivo
{
    /**
     * @param  int  $id  0 si es nueva
     * @param  array<string, string>  $cuentas  por las columnas de TipoActivo::cuentas()
     * @param  string  $disposicion  `acti_disposicionactivos.id`; vacía si no lleva
     */
    private function __construct(public int $id, public string $fecha, public array $cuentas, public string $centro, public string $disposicion)
    {
    }

    public static function fromInput(EntradaParametro $fila, TipoActivo $tipo): self
    {
        $columnas = array_keys($tipo->cuentas());

        return new self((int) $fila->texto('linea'), $fila->texto('fecha'), array_combine($columnas, array_map($fila->texto(...), $columnas)), $fila->texto('centro'), $tipo->conDisposicion() ? $fila->texto('disposicion') : '');
    }

    public static function fromRow(object $fila, TipoActivo $tipo): self
    {
        $columnas = array_keys($tipo->cuentas());

        return new self(
            (int) $fila->id,
            Fecha::fromRow($fila->fechainicial),
            array_combine($columnas, array_map(static fn (string $columna): string => trim((string) $fila->{$columna}), $columnas)),
            trim((string) $fila->centro_costos),
            $tipo->conDisposicion() && (int) $fila->disposicion_activos > 0 ? (string) $fila->disposicion_activos : '',
        );
    }

    /**
     * @return array<string, int|string>
     */
    public function toRow(): array
    {
        return ['fechainicial' => $this->fecha, ...$this->cuentas, 'disposicion_activos' => (int) $this->disposicion, 'centro_costos' => $this->centro];
    }

    /**
     * Los títulos de celdas().
     *
     * @return list<string>
     */
    public static function columnas(TipoActivo $tipo): array
    {
        return ['Desde', ...array_values($tipo->cuentas()), 'Centro de costo', ...($tipo->conDisposicion() ? ['Disposición'] : [])];
    }

    /**
     * Para la auditoría.
     *
     * @return list<string>
     */
    public function celdas(TipoActivo $tipo): array
    {
        return [$this->fecha ?: 'Sin fecha', ...array_values($this->cuentas), $this->centro, ...($tipo->conDisposicion() ? [$this->disposicion] : [])];
    }

    /** Dos con la misma clave serían las cuentas de lo mismo el mismo día: solo puede haber una. */
    public function clave(): string
    {
        return "{$this->fecha}|{$this->centro}|{$this->disposicion}";
    }
}
