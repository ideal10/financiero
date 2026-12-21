<?php

declare(strict_types=1);

namespace Modules\Presupuesto\AuxiliarPresupuestal;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * El PDF del auxiliar de un rubro, en hojas horizontales: los documentos con
 * las columnas de la pantalla, los totales resaltados y el resumen arriba.
 * La legacy no tenía PDF.
 */
final readonly class AuxiliarPresupuestalPdf
{
    public function __construct(
        private Issuer $issuer,
        private AuxiliarPresupuestal $auxiliar,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $money = static fn (float $value): string => '$'.number_format($value, 2);
        $filas = array_map(
            fn (FilaAuxiliar $fila): array => $fila->esTotal()
            ? ['cells' => [$fila->comprobante, '', '', '', '', '', $money($fila->valor)], 'kind' => 'subtotal']
            : ['cells' => [$fila->comprobante, $fila->consecutivo, $fila->tercero, $fila->objeto, $fila->fechaMostrada(), $fila->estado, $money($fila->valor)], 'kind' => ''],
            $this->auxiliar->filas
        );

        return new ListingPdf(
            $this->issuer,
            $this->auxiliar->titulo(),
            [
                'Fechas' => $this->auxiliar->filtros->rango(),
                'Rubro' => $this->auxiliar->nombreRubro(),
                'Clasificadores' => self::clasificadores($this->auxiliar),
            ],
            [
                ['label' => 'Tipo comprobante', 'width' => 38.0],
                ['label' => 'Consecutivo', 'width' => 30.0],
                ['label' => 'Tercero', 'width' => 55.0],
                ['label' => 'Objeto'],
                ['label' => 'Fecha', 'width' => 17.0, 'align' => 'C'],
                ['label' => 'Estado', 'width' => 14.0, 'align' => 'C'],
                ['label' => 'Valor', 'width' => 28.0, 'align' => 'R'],
            ],
            $filas,
            summary: array_map(fn (array $total): array => ['label' => $total['etiqueta'], 'value' => $money($total['valor'])], $this->auxiliar->resumen),
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
            fontSize: 6.5,
        );
    }

    /**
     * La fuente, la dependencia, la vigencia del gasto y el medio de pago,
     * con sus nombres, para el encabezado.
     */
    public static function clasificadores(AuxiliarPresupuestal $auxiliar): string
    {
        $rubro = $auxiliar->filtros->rubro;
        $nombre = static fn (string $codigo, string $clave): string => trim($codigo.' '.($auxiliar->descripcion[$clave] ?? ''));

        return implode(' · ', array_filter([
            'Fuente '.$nombre($rubro->fuente, 'nombre_fuente'),
            'Dependencia '.$nombre($rubro->dependencia, 'nombre_dependencia'),
            'Vig. gasto '.$nombre($rubro->vigenciaGasto, 'nombre_vigencia'),
            $rubro->medioPago,
        ]));
    }
}
