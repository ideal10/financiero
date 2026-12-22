<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresosDependencia;

/**
 * Una fila de la ejecución de una dependencia: una cuenta mayor (la suma de
 * sus rubros) o un rubro (cuenta, fuente, vigencia del gasto y medio de pago).
 */
final readonly class FilaDependencia
{
    public const string MAYOR = 'A';

    public const string RUBRO = 'C';

    /**
     * @param  string  $codigo  la cuenta mayor, o el rubro completo: `cuenta-fuente-dependencia-vigencia-medio`
     */
    public function __construct(
        public string $tipo,
        public string $codigo,
        public string $nombre,
        public ValoresPeriodo $valores,
        public string $cuenta,
        public string $dependencia = '',
        public string $vigenciaGasto = '',
        public string $fuente = '',
        public string $nombreFuente = '',
        public string $medioPago = '',
    ) {
    }

    public function esRubro(): bool
    {
        return $this->tipo === self::RUBRO;
    }

    public function profundidad(): int
    {
        return substr_count($this->cuenta, '.') + substr_count($this->cuenta, '-');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'tipo' => $this->tipo,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'profundidad' => $this->profundidad(),
            'cuenta' => $this->cuenta,
            'dependencia' => $this->dependencia,
            'vigencia_gasto' => $this->vigenciaGasto,
            'fuente' => $this->fuente,
            'nombre_fuente' => $this->nombreFuente,
            'medio_pago' => $this->medioPago,
            'alerta' => $this->esRubro() && $this->valores->alerta(),
            'valores' => $this->valores->pantalla(),
        ];
    }
}
