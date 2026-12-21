<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresos;

/**
 * Una fila de la ejecución de ingresos: un mayor (`A`, la suma de sus
 * rubros), un rubro (`C`: cuenta, dependencia, vigencia del gasto, fuente,
 * medio de pago y clasificador de una base) o el desglose de un rubro por
 * CPC (`P`, solo el recaudo, debajo de su rubro).
 */
final readonly class FilaIngresos
{
    public const string MAYOR = 'A';

    public const string RUBRO = 'C';

    public const string CPC = 'P';

    public function __construct(
        public string $tipo,
        public string $codigo,
        public string $nombre,
        public ValoresIngresos $valores,
        public string $unidad = '',
        public string $seccion = '',
        public string $nombreSeccion = '',
        public string $vigenciaGasto = '',
        public string $fuente = '',
        public string $nombreFuente = '',
        public string $medioPago = '',
        public string $cpc = '',
        public string $nombreCpc = '',
        public string $clasificador = '',
        public string $nombreClasificador = '',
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
     * El nivel de la cuenta: sus partes separadas por punto, con el que la
     * legacy filtraba (`codigo.split('.').length <= nivel`).
     */
    public function nivel(): int
    {
        return count(explode('.', $this->codigo));
    }

    /**
     * La clave de orden de la legacy, que ordenaba las filas como texto
     * (`arbolIngresos.sort()`): código, nombre, tipo, vigencia del gasto,
     * dependencia, fuente, medio de pago y CPC, separados por coma. Así el
     * mayor va antes de sus cuentas (la coma es menor que el punto) y el
     * desglose por CPC después de su rubro. La base va después del tipo.
     */
    public function claveOrden(): string
    {
        $tipo = $this->esCpc() ? self::RUBRO : $this->tipo;

        return implode(',', [$this->codigo, $this->nombre, $tipo, $this->unidad, $this->vigenciaGasto, $this->seccion, $this->fuente, $this->nombreFuente, $this->medioPago, $this->cpc, $this->clasificador]);
    }

    /**
     * La sangría en la pantalla: el nivel de la cuenta; el desglose por CPC,
     * uno más que su rubro.
     */
    public function profundidad(): int
    {
        return $this->nivel() - 1 + ($this->esCpc() ? 1 : 0);
    }

    /**
     * @return array{tipo: string, nivel: int, profundidad: int, codigo: string, nombre: string, unidad: string, seccion: string, nombre_seccion: string, vigencia_gasto: string, fuente: string, nombre_fuente: string, medio_pago: string, cpc: string, nombre_cpc: string, clasificador: string, nombre_clasificador: string, valores: array{inicial: float, adicion: float, reduccion: float, definitivo: float, recaudo: float, saldo: float, porcentaje: float}}
     */
    public function toArray(): array
    {
        return [
            'tipo' => $this->tipo,
            'nivel' => $this->nivel(),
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
            'clasificador' => $this->clasificador,
            'nombre_clasificador' => $this->nombreClasificador,
            'valores' => $this->valores->completos(),
        ];
    }
}
