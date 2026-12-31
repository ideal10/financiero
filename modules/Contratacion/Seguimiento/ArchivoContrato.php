<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

/** Un PDF del contrato: un anexo de su registro, de una adición o el de una novedad. */
final readonly class ArchivoContrato
{
    /**
     * @param  string  $fecha  aaaa-mm-dd, con hora o sin ella
     * @param  string  $archivo  como lo guarda DocumentoContrato
     */
    public function __construct(
        public string $etapa,
        public string $documento,
        public string $nombre,
        public string $fecha,
        public string $usuario,
        public string $archivo,
        public ?string $url,
    ) {
    }
}
