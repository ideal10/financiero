<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosCpc;

use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;

/**
 * Una fila de la ejecución de gastos por CPC: un mayor (A), un rubro (C) o
 * el desglose de un rubro por CPC (P, la fila D de la legacy), que solo
 * lleva la ejecución (disponibilidad, compromisos, obligaciones y pagos).
 */
final readonly class FilaGastosCpc
{
    /** Cuenta mayor del catálogo. */
    public const string MAYOR = 'A';

    /** Rubro: cuenta, dependencia, vigencia del gasto, fuente y medio. */
    public const string RUBRO = 'C';

    /** Desglose de un rubro por CPC. */
    public const string CPC = 'P';

    public function __construct(
        public string $tipo,
        public string $codigo,
        public string $nombre,
        public ValoresEjecucion $valores,
        public string $unidad = '',
        public string $seccion = '',
        public string $nombreSeccion = '',
        public string $vigenciaGasto = '',
        public string $fuente = '',
        public string $nombreFuente = '',
        public string $medioPago = '',
        public string $cpc = '',
        public string $nombreCpc = '',
    ) {
    }

    public function esMayor(): bool
    {
        return $this->tipo === self::MAYOR;
    }

    public function esCpc(): bool
    {
        return $this->tipo === self::CPC;
    }

    /**
     * Si la cuenta es de bienes y servicios diferentes de activos (2.1.2.02),
     * que la legacy resaltaba en azul.
     */
    public function esBienesYServicios(): bool
    {
        return str_starts_with($this->codigo, FiltrosGastosCpc::BIENES_Y_SERVICIOS);
    }

    /**
     * Si la fila va en amarillo, como en la legacy: saldo negativo, o
     * disponibilidad menor que compromisos, compromisos menor que
     * obligaciones u obligaciones menor que pagos. El desglose por CPC no
     * tiene saldo, así que solo cuenta la ejecución.
     */
    public function alerta(): bool
    {
        $valores = $this->valores;
        if ($this->esCpc()) {
            return $valores->cdp < $valores->rp || $valores->rp < $valores->cxp || $valores->cxp < $valores->egreso;
        }

        return $valores->alerta();
    }

    /**
     * La sangría en la pantalla: el nivel de la cuenta (sus partes separadas
     * por punto); el desglose por CPC, uno más que su rubro.
     */
    public function profundidad(): int
    {
        return count(explode('.', $this->codigo)) - 1 + ($this->esCpc() ? 1 : 0);
    }

    /**
     * La clave de orden. La legacy ordenaba las cuentas como texto (código,
     * nombre y tipo unidos por coma, `ordenarArbol()`), así el mayor va antes
     * de sus cuentas (la coma es menor que el punto); dentro de una cuenta,
     * las filas por fuente (`array_sort_by(…, 5)`). Después van la base, la
     * dependencia, la vigencia del gasto y el medio, y el desglose por CPC
     * después de su rubro.
     */
    public function claveOrden(): string
    {
        $tipo = $this->esCpc() ? self::RUBRO : $this->tipo;

        return implode(',', [$this->codigo, $this->nombre, $tipo])."\x1f".mb_strtolower($this->fuente)."\x1f".implode("\x1f", [$this->unidad, $this->seccion, $this->vigenciaGasto, $this->medioPago, $this->cpc]);
    }

    /**
     * @return array{tipo: string, profundidad: int, codigo: string, nombre: string, unidad: string, seccion: string, nombre_seccion: string, vigencia_gasto: string, fuente: string, nombre_fuente: string, medio_pago: string, cpc: string, nombre_cpc: string, bienes_servicios: bool, alerta: bool, valores: array<string, float>}
     */
    public function toArray(): array
    {
        return [
            'tipo' => $this->tipo,
            'profundidad' => $this->profundidad(),
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'unidad' => $this->unidad,
            'seccion' => $this->seccion,
            'nombre_seccion' => $this->nombreSeccion,
            'vigencia_gasto' => $this->vigenciaGasto,
            'fuente' => $this->fuente,
            'nombre_fuente' => $this->nombreFuente,
            'medio_pago' => $this->medioPago,
            'cpc' => $this->cpc,
            'nombre_cpc' => $this->nombreCpc,
            'bienes_servicios' => $this->esBienesYServicios(),
            'alerta' => $this->alerta(),
            'valores' => $this->valores->completos(),
        ];
    }
}
