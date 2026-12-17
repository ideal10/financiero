<?php

declare(strict_types=1);

namespace Modules\Contabilidad\TrazabilidadAlmacen;

/**
 * The two screens of Contabilidad > Herramientas > Estado comprobantes >
 * Trazabilidad. The value is what the screens post as `reporte`.
 */
enum WarehouseTraceabilityReport: string
{
    /** Trazabilidad documentos radicados stock de almacén (cont-trazabilidadRadicados.php). */
    case StockPurchases = 'radicados';

    /** Trazabilidad entradas almacén (cont-trazabilidadEntradasAlmacen.php). */
    case WarehouseEntries = 'entradas';

    /**
     * The title of the screen and of the Excel, as the menu names the option.
     */
    public function title(): string
    {
        return match ($this) {
            self::StockPurchases => 'Trazabilidad documentos radicados stock de almacén',
            self::WarehouseEntries => 'Trazabilidad entradas almacén',
        };
    }

    /**
     * The last segment of the screen's route
     * (contabilidad/herramientas/estado-comprobantes/{segment}).
     */
    public function routeSegment(): string
    {
        return match ($this) {
            self::StockPurchases => 'trazabilidad-radicados',
            self::WarehouseEntries => 'trazabilidad-entradas-almacen',
        };
    }

    public function fileName(): string
    {
        return match ($this) {
            self::StockPurchases => 'trazabilidad-radicados-stock-almacen.xlsx',
            self::WarehouseEntries => 'trazabilidad-entradas-almacen.xlsx',
        };
    }

    /**
     * The sentence shown when the period has nothing to trace.
     */
    public function emptyMessage(): string
    {
        return match ($this) {
            self::StockPurchases => 'No hay documentos radicados de stock de almacén en el periodo.',
            self::WarehouseEntries => 'No hay entradas de almacén en el periodo.',
        };
    }
}
