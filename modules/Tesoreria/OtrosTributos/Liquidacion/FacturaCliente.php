<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos\Liquidacion;

/**
 * Los datos del tercero que imprime FacturaPdf; vacíos los que no están
 * registrados.
 */
final readonly class FacturaCliente
{
    /**
     * @param  string  $document  con el dígito de verificación, si lo tiene
     */
    public function __construct(
        public string $document,
        public string $address = '',
        public string $phone = '',
        public string $city = '',
        public string $email = '',
    ) {
    }
}
