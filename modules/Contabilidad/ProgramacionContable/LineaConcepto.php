<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ProgramacionContable;

use Modules\Contabilidad\EntradaParametro;

/**
 * Una cuenta de un concepto (`conceptoscontables_det`): desde cuándo rige, si va
 * al débito o al crédito y en qué centro de costo.
 */
final readonly class LineaConcepto
{
    public const string DEBITO = 'D';

    public const string CREDITO = 'C';

    /** Los títulos de celdas(). */
    public const array COLUMNAS = ['Desde', 'Tipo', 'Cuenta', 'Centro de costo', 'Destino de compra', 'Cuenta asociada'];

    /**
     * @param  int  $id  `id_det`; 0 si es nueva
     * @param  string  $lado  DEBITO, CREDITO o vacío: hay filas guardadas sin ninguno
     * @param  string  $destino  `almdestinocompra.codigo`, en los débitos de gasto
     * @param  string  $asociada  la cuenta crédito de ese débito
     */
    public function __construct(
        public int $id,
        public string $fecha,
        public string $lado,
        public string $cuenta,
        public string $centro,
        public string $destino = '',
        public string $asociada = '',
    ) {
    }

    public static function fromInput(EntradaParametro $fila): self
    {
        return new self((int) $fila->texto('linea'), $fila->texto('fecha'), $fila->texto('lado'), $fila->texto('cuenta'), $fila->texto('centro'), $fila->texto('destino'), $fila->texto('asociada'));
    }

    public static function fromRow(object $fila): self
    {
        return new self(
            (int) $fila->id_det,
            Fecha::fromRow($fila->fechainicial),
            match ('S') {
                $fila->debito => self::DEBITO,
                $fila->credito => self::CREDITO,
                default => '',
            },
            trim((string) $fila->cuenta),
            trim((string) $fila->cc),
            trim((string) $fila->destino_compra),
            trim((string) $fila->asociado_a),
        );
    }

    /** Como se guarda una nueva o una que cambió: el destino y la cuenta asociada son solo de los débitos de gasto. */
    public function paraGuardar(TipoConcepto $tipo): self
    {
        return $tipo->conDestino() && $this->lado === self::DEBITO ? $this : new self($this->id, $this->fecha, $this->lado, $this->cuenta, $this->centro);
    }

    /**
     * @return array<string, string>
     */
    public function toRow(): array
    {
        return [
            'cuenta' => $this->cuenta, 'cc' => $this->centro, 'debito' => $this->lado === self::DEBITO ? 'S' : 'N', 'credito' => $this->lado === self::CREDITO ? 'S' : 'N',
            'fechainicial' => $this->fecha, 'asociado_a' => $this->asociada, 'destino_compra' => $this->destino,
        ];
    }

    /** Dos con la misma clave dicen lo mismo. */
    public function clave(): string
    {
        return implode('|', $this->celdas());
    }

    /**
     * Para la auditoría.
     *
     * @return list<string>
     */
    public function celdas(): array
    {
        return [
            $this->fecha ?: 'Sin fecha',
            match ($this->lado) {
                self::DEBITO => 'Débito',
                self::CREDITO => 'Crédito',
                default => 'Sin definir',
            },
            $this->cuenta, $this->centro, $this->destino, $this->asociada,
        ];
    }
}
