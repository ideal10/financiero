<?php

declare(strict_types=1);

namespace Modules\Contratacion\CertificadoContratos;

use Modules\Tesoreria\Tercero\TerceroRecord;

/** El tercero al que se le certifican los contratos, como lo nombra el certificado. */
final readonly class Contratista
{
    private const int NIT = 31;

    /** Las siglas del certificado por `terceros.tipodoc`, con el "cc" en minúscula de siempre. */
    private const array SIGLAS = [11 => 'RC', 12 => 'TI', 13 => 'cc', 21 => 'TE', 22 => 'CE', self::NIT => 'NIT', 41 => 'Pasaporte'];

    /** Los documentos que se nombran con "el": registro civil, NIT y pasaporte. */
    private const array MASCULINOS = [11, self::NIT, 41];

    public function __construct(
        public string $documento,
        public string $nombre,
        public int $tipoDocumento,
        public string $nombreTipoDocumento = '',
        public string $digito = '',
    ) {
    }

    /** Una fila de `terceros` con `tipo_documento`, el nombre de su tipo de documento. */
    public static function fromRow(object $fila): self
    {
        return new self((string) $fila->cedulanit, TerceroRecord::name($fila), (int) $fila->tipodoc, trim((string) $fila->tipo_documento), trim((string) $fila->codver));
    }

    public function sigla(): string
    {
        return self::SIGLAS[$this->tipoDocumento] ?? ($this->nombreTipoDocumento !== '' ? $this->nombreTipoDocumento : 'cc');
    }

    /** "1,234,567", o "900,123,456-7" si es un NIT. Un documento con letras queda como está. */
    public function numero(): string
    {
        if (! ctype_digit($this->documento)) {
            return $this->documento;
        }
        $numero = number_format((float) $this->documento);

        return $this->tipoDocumento === self::NIT && $this->digito !== '' ? "{$numero}-{$this->digito}" : $numero;
    }

    /** "el NIT número 900,123,456-7" */
    public function identificacion(): string
    {
        return (in_array($this->tipoDocumento, self::MASCULINOS, true) ? 'el' : 'la')." {$this->sigla()} número {$this->numero()}";
    }
}
