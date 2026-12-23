<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos\Liquidacion;

/**
 * El código de barras GS1-128 con que el banco y AMS reconocen la liquidación:
 * (8020) la referencia, que es el servicio 03, el número en 7 cifras y nueve
 * ceros; (3900) el valor en 10 cifras; y (96) la fecha, que también es la
 * fecha límite. Si la entidad tiene un código asignado va primero.
 *
 * Se conserva de la página vieja que el valor va como está guardado: uno con
 * centavos lleva el punto.
 */
final readonly class CodigoBarras
{
    /** El servicio "otros recaudos" en la consulta de api/other-collections-pending.php. */
    private const string SERVICE = '03';

    /**
     * @param  string  $text  el texto que se lee debajo
     * @param  string  $data  lo que codifica, con FNC1 (el carácter 241 de TCPDF) entre los campos
     */
    private function __construct(public string $text, public string $data)
    {
    }

    /**
     * @param  array{identifier: string, code: string}|null  $prefix  ver LiquidacionRepository::barcodePrefix()
     */
    public static function of(Liquidacion $settlement, ?array $prefix): self
    {
        $separator = chr(241);
        $reference = self::SERVICE.str_pad((string) $settlement->number, 7, '0', STR_PAD_LEFT).'000000000';
        $value = str_pad($settlement->total, 10, '0', STR_PAD_LEFT);
        $date = str_replace('-', '', $settlement->date);

        return new self(
            ($prefix === null ? '' : "({$prefix['identifier']}){$prefix['code']}")."(8020){$reference}(3900){$value}(96){$date}",
            $separator.($prefix === null ? '' : $prefix['identifier'].$prefix['code'])."8020{$reference}{$separator}3900{$value}{$separator}96{$date}",
        );
    }
}
