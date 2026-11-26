<?php

declare(strict_types=1);

namespace App\Contracting;

/**
 * The Word templates the contract registration fills in. Each tenant keeps
 * its own copy in its assets zone, under the file name the legacy clones
 * used (plantillas/<value>.docx).
 */
enum ContractTemplate: string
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
     * The template's logical path in the assets zone.
     */
    public function path(): string
    {
        return "plantillas/{$this->value}.docx";
    }
}
