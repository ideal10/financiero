<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\RegistroContrato;

use Modules\Contratacion\RegistroContrato\DocumentoContrato;
use Modules\Contratacion\RegistroContrato\TipoContrato;
use PHPUnit\Framework\TestCase;

final class DocumentoContratoTest extends TestCase
{
    public function test_the_files_keep_the_legacy_stage_kind_and_name(): void
    {
        $this->assertSame(['precontractual', 'certificado_plan_compras', 'precontractual_certificado_plan_compras'], [DocumentoContrato::PlanCompras->stage(), DocumentoContrato::PlanCompras->kind(), DocumentoContrato::PlanCompras->filePrefix()]);
        $this->assertSame(['precontractual', 'otro', 'precontractual_otro'], [DocumentoContrato::OtroPrecontractual->stage(), DocumentoContrato::OtroPrecontractual->kind(), DocumentoContrato::OtroPrecontractual->filePrefix()]);
        $this->assertSame(['contractual', 'resolucion_adjudicacion', 'contractual_resolucion'], [DocumentoContrato::ResolucionAdjudicacion->stage(), DocumentoContrato::ResolucionAdjudicacion->kind(), DocumentoContrato::ResolucionAdjudicacion->filePrefix()]);
        $this->assertSame(['postcontractual', 'acta_inicio', 'postcontractual_acta_inicio'], [DocumentoContrato::ActaInicio->stage(), DocumentoContrato::ActaInicio->kind(), DocumentoContrato::ActaInicio->filePrefix()]);
        $this->assertCount(18, DocumentoContrato::cases());
    }

    public function test_the_contract_types_keep_the_legacy_names(): void
    {
        $this->assertSame('Prestacion de servicios profesionales', TipoContrato::labelOf(4));
        $this->assertSame('Prestacion de servicios de apoyo a la gestión', TipoContrato::labelOf(6));
        $this->assertSame('', TipoContrato::labelOf(0));
        $this->assertCount(6, TipoContrato::options());
    }
}
