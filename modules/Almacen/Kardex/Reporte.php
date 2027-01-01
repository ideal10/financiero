<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

use App\Spreadsheet\ListingSpreadsheet;

/**
 * Los cuatro reportes del kardex y sus columnas.
 */
enum Reporte: string
{
    case Existencias = 'existencias';
    case Kardex = 'kardex';
    case Movimientos = 'movimientos';
    case Correcciones = 'correcciones';

    public function titulo(): string
    {
        return match ($this) {
            self::Existencias => 'Existencias',
            self::Kardex => 'Kardex de un artículo',
            self::Movimientos => 'Movimientos del kardex',
            self::Correcciones => 'Reversiones y anulaciones',
        };
    }

    /**
     * Las columnas de su Excel: la clave en la fila, el título, el ancho y el
     * tipo. Las cantidades y los valores van como números.
     *
     * @return array<string, array{title: string, width: int, type: string}>
     */
    public function columnas(): array
    {
        $columnas = match ($this) {
            self::Existencias => [
                'codigo' => ['Código', 14, ListingSpreadsheet::CODE], 'articulo' => ['Artículo', 40, ListingSpreadsheet::TEXT], 'categoria' => ['Categoría', 20, ListingSpreadsheet::TEXT], 'bodega' => ['Bodega', 24, ListingSpreadsheet::TEXT],
                'flujo' => ['Flujo', 13, ListingSpreadsheet::CODE], 'metodo' => ['Método', 12, ListingSpreadsheet::CODE], 'unidad' => ['Unidad', 10, ListingSpreadsheet::CODE], 'cantidad' => ['Existencia', 13, ListingSpreadsheet::AMOUNT],
                'unitario' => ['Costo unitario', 15, ListingSpreadsheet::AMOUNT], 'valor' => ['Valor', 17, ListingSpreadsheet::AMOUNT],
            ],
            self::Kardex => [
                'fecha' => ['Fecha', 12, ListingSpreadsheet::DATE], 'documento' => ['Documento', 24, ListingSpreadsheet::TEXT], 'detalle' => ['Detalle', 30, ListingSpreadsheet::TEXT],
                'entrada_cantidad' => ['Entra', 11, ListingSpreadsheet::AMOUNT], 'entrada_unitario' => ['Costo unitario', 14, ListingSpreadsheet::AMOUNT], 'entrada_valor' => ['Valor que entra', 15, ListingSpreadsheet::AMOUNT],
                'salida_cantidad' => ['Sale', 11, ListingSpreadsheet::AMOUNT], 'salida_unitario' => ['Costo unitario', 14, ListingSpreadsheet::AMOUNT], 'salida_valor' => ['Valor que sale', 15, ListingSpreadsheet::AMOUNT],
                'saldo_cantidad' => ['Saldo', 11, ListingSpreadsheet::AMOUNT], 'saldo_unitario' => ['Costo unitario', 14, ListingSpreadsheet::AMOUNT], 'saldo_valor' => ['Valor del saldo', 16, ListingSpreadsheet::AMOUNT],
            ],
            self::Movimientos => [
                'fecha' => ['Fecha', 12, ListingSpreadsheet::DATE], 'documento' => ['Documento', 26, ListingSpreadsheet::TEXT], 'estado_nombre' => ['Estado', 13, ListingSpreadsheet::CODE], 'articulo' => ['Artículo', 38, ListingSpreadsheet::TEXT],
                'bodega' => ['Bodega', 22, ListingSpreadsheet::TEXT], 'flujo' => ['Flujo', 13, ListingSpreadsheet::CODE], 'cantidad' => ['Cantidad', 12, ListingSpreadsheet::AMOUNT], 'unitario' => ['Costo unitario', 15, ListingSpreadsheet::AMOUNT],
                'valor' => ['Valor', 16, ListingSpreadsheet::AMOUNT], 'tercero' => ['Tercero', 28, ListingSpreadsheet::TEXT], 'usuario' => ['Usuario', 22, ListingSpreadsheet::TEXT],
            ],
            self::Correcciones => [
                'fecha' => ['Fecha', 12, ListingSpreadsheet::DATE], 'documento' => ['Corrección', 18, ListingSpreadsheet::TEXT], 'original' => ['Documento corregido', 24, ListingSpreadsheet::TEXT], 'original_fecha' => ['Su fecha', 12, ListingSpreadsheet::DATE],
                'articulo' => ['Artículo', 34, ListingSpreadsheet::TEXT], 'bodega' => ['Bodega', 22, ListingSpreadsheet::TEXT], 'movido' => ['Cantidad original', 13, ListingSpreadsheet::AMOUNT], 'cantidad' => ['Corregida', 12, ListingSpreadsheet::AMOUNT],
                'pendiente' => ['Sin corregir', 12, ListingSpreadsheet::AMOUNT], 'valor' => ['Valor', 16, ListingSpreadsheet::AMOUNT], 'motivo' => ['Motivo', 34, ListingSpreadsheet::TEXT], 'autorizado' => ['Autorizada', 11, ListingSpreadsheet::CODE], 'usuario' => ['Usuario', 22, ListingSpreadsheet::TEXT],
            ],
        };

        return array_map(static fn (array $columna): array => ['title' => $columna[0], 'width' => $columna[1], 'type' => $columna[2]], $columnas);
    }
}
