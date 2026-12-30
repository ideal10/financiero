<?php

declare(strict_types=1);

namespace Modules\GestionHumana;

/**
 * Los documentos de Gestión Humana que toman sus firmantes de "Firmas pdf"
 * (Administración > Recursos) por su llave (`adm_firma.llave`): el id cambia de una
 * entidad a otra. Los anteriores (aprobar, solicitud, desprendible) siguen con su id.
 */
enum DocumentoFirmado: string
{
    case CertificadoLaboral = 'gestion-humana.certificado-laboral';
}
