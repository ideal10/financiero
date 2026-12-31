<?php

declare(strict_types=1);

namespace Modules\Contratacion;

/**
 * Los documentos de contratación que toman sus firmantes de "Firmas pdf"
 * (Administración > Recursos) por su llave (`adm_firma.llave`): el id cambia de una
 * entidad a otra.
 */
enum DocumentoFirmado: string
{
    case CertificadoContratos = 'contratacion.certificado-contratos-tercero';
}
