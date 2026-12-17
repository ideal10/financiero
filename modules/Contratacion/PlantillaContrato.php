<?php

declare(strict_types=1);

namespace Modules\Contratacion;

/**
 * The Word templates the contract registration fills in. Each tenant keeps
 * its own copy in its assets zone, under the file name the legacy clones
 * used (plantillas/<value>.docx).
 */
enum PlantillaContrato: string
{
    /** Filled in by presupuesto_ccpet/registroContrato/controllers/registroActaInicio_controller.php. */
    case StartRecord = 'ACTA_DE_INICIO';

    /** Filled in by presupuesto_ccpet/registroContrato/controllers/registroMinuta_controller.php. */
    case ServicesContract = 'MINUTA_CPS';

    /**
     * The name shown to staff.
     */
    public function label(): string
    {
        return match ($this) {
            self::StartRecord => 'Acta de inicio',
            self::ServicesContract => 'Minuta contrato de prestación de servicios',
        };
    }

    /**
     * The error shown to staff when their entity has not uploaded this
     * template, pointing them to the screen where it is uploaded.
     */
    public function missingMessage(): string
    {
        return "La entidad no tiene cargada la plantilla \"{$this->label()}\". "
            .'Cárguela en Parametrización > Presupuesto > Plantillas de contratos.';
    }

    /**
     * The template's logical path in the assets zone.
     */
    public function path(): string
    {
        return "plantillas/{$this->value}.docx"; // @storage-path
    }
}
