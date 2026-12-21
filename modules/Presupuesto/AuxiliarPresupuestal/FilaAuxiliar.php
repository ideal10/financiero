<?php

declare(strict_types=1);

namespace Modules\Presupuesto\AuxiliarPresupuestal;

/**
 * Una fila del auxiliar: un documento (disponibilidad, compromiso, recibo…)
 * con su valor en el rubro, o un total (Definitivo, Total compromisos…).
 * `enlace` es la pantalla que abre el documento, relativa a la raíz.
 */
final readonly class FilaAuxiliar
{
    public const string DOCUMENTO = 'D';

    public const string TOTAL = 'T';

    public function __construct(
        public string $tipo,
        public string $comprobante,
        public float $valor,
        public string $consecutivo = '',
        public string $tercero = '',
        public string $objeto = '',
        public string $fecha = '',
        public string $estado = '',
        public string $enlace = '',
    ) {
    }

    public static function total(string $comprobante, float $valor): self
    {
        return new self(self::TOTAL, $comprobante, round($valor, 2));
    }

    public function esTotal(): bool
    {
        return $this->tipo === self::TOTAL;
    }

    /**
     * La fecha como se muestra: `dd/mm/aaaa`, o como venga si no es una
     * fecha (el inicial muestra su vigencia).
     */
    public function fechaMostrada(): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $this->fecha, $partes) === 1) {
            return $partes[3].'/'.$partes[2].'/'.$partes[1];
        }

        return $this->fecha;
    }

    /**
     * @return array{tipo: string, comprobante: string, consecutivo: string, tercero: string, objeto: string, fecha: string, estado: string, valor: float, enlace: string}
     */
    public function toArray(): array
    {
        return [
            'tipo' => $this->tipo,
            'comprobante' => $this->comprobante,
            'consecutivo' => $this->consecutivo,
            'tercero' => $this->tercero,
            'objeto' => $this->objeto,
            'fecha' => $this->fechaMostrada(),
            'estado' => $this->estado,
            'valor' => $this->valor,
            'enlace' => $this->enlace,
        ];
    }
}
