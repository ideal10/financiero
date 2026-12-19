<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

/**
 * The files a contract registration keeps, by stage, as the legacy screen
 * stored them in `ccp_registro_contrato_documentos`: the stage in
 * `nombre_tipo`, the kind in `tipo`, and a file named after the prefix, the
 * registration's id and a random suffix under informacion/proyectos/temp/.
 * The value is the form field the screen posts the file in.
 */
enum DocumentoContrato: string
{
    case PlanCompras = 'precontractual_compras';
    case BancoProyectos = 'precontractual_proyectos';
    case Disponibilidad = 'precontractual_disponibilidad';
    case EstudioSector = 'precontractual_sector';
    case EstudioPrevio = 'precontractual_previo';
    case MatrizRiesgos = 'precontractual_matriz';
    case OtroPrecontractual = 'precontractual_otro';
    case Pliego = 'contractual_pliego';
    case ResolucionAdjudicacion = 'contractual_resolucion';
    case Contrato = 'contractual_contrato';
    case Designacion = 'contractual_designacion';
    case OtroContractual = 'contractual_otro';
    case AprobacionPolizas = 'postcontractual_aprobacion';
    case ActaInicio = 'postcontractual_acta_inicio';
    case Informes = 'postcontractual_informes';
    case Modificaciones = 'postcontractual_modificaciones';
    case ActaTerminacion = 'postcontractual_acta_terminacion';
    case ActaLiquidacion = 'postcontractual_acta_liquidacion';

    /** Where the files are stored, as the legacy uploadFile() default put them. */
    public const string DIRECTORY = '/informacion/proyectos/temp/'; // @storage-path

    /**
     * The stage (`nombre_tipo`): precontractual, contractual or postcontractual.
     */
    public function stage(): string
    {
        return explode('_', $this->value, 2)[0];
    }

    /**
     * The kind within the stage (`tipo`).
     */
    public function kind(): string
    {
        return match ($this) {
            self::PlanCompras => 'certificado_plan_compras',
            self::BancoProyectos => 'certificado_banco_proyectos',
            self::Disponibilidad => 'certificado_disponibilidad',
            self::EstudioSector => 'estudio_sector',
            self::EstudioPrevio => 'estudio_previo',
            self::MatrizRiesgos => 'matriz_riesgos',
            self::OtroPrecontractual, self::OtroContractual => 'otro',
            self::Pliego => 'pliego_condiciones',
            self::ResolucionAdjudicacion => 'resolucion_adjudicacion',
            self::Contrato => 'contrato',
            self::Designacion => 'designacion_interventoria',
            self::AprobacionPolizas => 'aprobacion',
            self::ActaInicio => 'acta_inicio',
            self::Informes => 'informes',
            self::Modificaciones => 'modificaciones',
            self::ActaTerminacion => 'acta_terminacion',
            self::ActaLiquidacion => 'acta_liquidacion',
        };
    }

    /**
     * The start of the stored file name; the precontractual ones repeat
     * the kind, the others the field, as the legacy controller named them.
     */
    public function filePrefix(): string
    {
        return $this->stage() === 'precontractual' ? 'precontractual_'.$this->kind() : $this->value;
    }

    /**
     * Whether the kind keeps several files, each with the name staff give
     * it ("Otro" of the precontractual and contractual stages, "Informes"
     * of the postcontractual one); the others keep one, the latest.
     */
    public function takesMany(): bool
    {
        return in_array($this, [self::OtroPrecontractual, self::OtroContractual, self::Informes], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::PlanCompras => 'Certificado de plan de compras',
            self::BancoProyectos => 'Certificado de banco de proyectos',
            self::Disponibilidad => 'Certificado de disponibilidad',
            self::EstudioSector => 'Estudio del sector',
            self::EstudioPrevio => 'Estudio previo',
            self::MatrizRiesgos => 'Matriz de riesgos',
            self::OtroPrecontractual, self::OtroContractual => 'Otro',
            self::Pliego => 'Pliego de condiciones',
            self::ResolucionAdjudicacion => 'Resolución de adjudicación',
            self::Contrato => 'Contrato',
            self::Designacion => 'Designacion y/o contrato supervision e interventoria',
            self::AprobacionPolizas => 'Aprobación de polizas',
            self::ActaInicio => 'Acta de inicio',
            self::Informes => 'Informes',
            self::Modificaciones => 'Modificaciones',
            self::ActaTerminacion => 'Acta de terminación',
            self::ActaLiquidacion => 'Acta de liquidación',
        };
    }
}
