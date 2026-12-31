<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Descuento;

/** Un descuento en Buscar, con lo que se le ha pagado. */
final readonly class DescuentoEncontrado
{
    /** humretenempleados.estado => su nombre */
    public const array ESTADOS = ['S' => 'Activo', 'P' => 'Pagado', 'N' => 'Inactivo'];

    /**
     * @param  string  $variable  "CSF:02", como el filtro
     * @param  list<CuotaDescuento>  $cuotas
     * @param  string  $mesActual  AAAA-MM
     */
    public function __construct(
        public int $id,
        public string $fecha,
        public int $contrato,
        public string $documento,
        public string $nombre,
        public string $descripcion,
        public string $variable,
        public string $nombreVariable,
        public float $valor,
        public string $estado,
        public bool $retirado,
        public array $cuotas,
        public string $mesActual,
    ) {
    }

    public function pagado(): float
    {
        return array_sum(array_map(static fn (CuotaDescuento $cuota): float => $cuota->pagada ? $cuota->valor : 0.0, $this->cuotas));
    }

    /** "2 de 12". */
    public function avance(): string
    {
        return count(array_filter($this->cuotas, static fn (CuotaDescuento $cuota): bool => $cuota->pagada)).' de '.count($this->cuotas);
    }

    /** El inactivo, y el que quedó pagado con cuotas sin pagar porque se anuló su egreso. */
    public function activable(): bool
    {
        return self::sePuedeActivar($this->estado, $this->cuotas);
    }

    /** @param  list<CuotaDescuento>  $cuotas */
    public static function sePuedeActivar(string $estado, array $cuotas): bool
    {
        return $estado === 'N' || ($estado === 'P' && array_any($cuotas, static fn (CuotaDescuento $cuota): bool => $cuota->pendiente()));
    }

    /** Uno solo: el de un retirado no espera ningún mes. */
    public function aviso(): ?AvisoDescuento
    {
        $pendientes = $this->estado === 'S' ? $this->pendientes() : [];

        return match (true) {
            $pendientes === [] => null,
            $this->retirado => AvisoDescuento::Retirado,
            min(array_map(static fn (CuotaDescuento $cuota): string => $cuota->mes, $pendientes)) < $this->mesActual => AvisoDescuento::Atrasado,
            default => null,
        };
    }

    public function enMes(string $mes): bool
    {
        return array_any($this->cuotas, static fn (CuotaDescuento $cuota): bool => $cuota->mes === $mes);
    }

    /** @return array<string, int|float|string|bool>  la fila de la pantalla */
    public function fila(): array
    {
        return [
            'id' => $this->id, 'fecha' => $this->fecha, 'contrato' => $this->contrato, 'documento' => $this->documento, 'nombre' => $this->nombre, 'descripcion' => $this->descripcion,
            'variable' => $this->nombreVariable, 'valor' => $this->valor, 'pagado' => $this->pagado(), 'cuotas' => $this->avance(), 'estado' => $this->estado,
            'aviso' => match ($this->aviso()) {
                AvisoDescuento::Retirado => 'Persona retirada',
                AvisoDescuento::Atrasado => 'Con meses sin descontar',
                null => '',
            },
            'activable' => $this->activable(),
        ];
    }

    /** @return list<CuotaDescuento> */
    private function pendientes(): array
    {
        return array_values(array_filter($this->cuotas, static fn (CuotaDescuento $cuota): bool => $cuota->pendiente()));
    }
}
