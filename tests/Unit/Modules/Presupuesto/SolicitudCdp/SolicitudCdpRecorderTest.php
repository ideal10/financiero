<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SolicitudCdp;

use Modules\Presupuesto\Cdp\VigenciaFutura;
use Modules\Presupuesto\SolicitudCdp\EdicionSolicitudCdp;
use Modules\Presupuesto\SolicitudCdp\InvalidSolicitudCdp;
use Modules\Presupuesto\SolicitudCdp\LineaSolicitud;
use Modules\Presupuesto\SolicitudCdp\NuevaSolicitudCdp;
use Modules\Presupuesto\SolicitudCdp\SaldoSolicitudQuery;
use Modules\Presupuesto\SolicitudCdp\SolicitudCdpCatalog;
use Modules\Presupuesto\SolicitudCdp\SolicitudCdpRecorder;
use Modules\Presupuesto\SolicitudCdp\VigenciasFuturasSolicitud;
use PHPUnit\Framework\TestCase;

final class SolicitudCdpRecorderTest extends TestCase
{
    use SolicitudCdpDatabase;

    protected function setUp(): void
    {
        $this->solicitudDatabase();
    }

    public function test_it_creates_the_request_with_the_next_number_of_the_user_fiscal_year_its_lines_future_years_and_audit(): void
    {
        $this->seedRequest(['consecutivo' => 41, 'estado' => 'A', 'fecha_solicitud' => '2026-12-20']);

        $created = $this->recorder()->create($this->request([$this->investmentLineWith(600), $this->operatingLine(300)], futureYears: new VigenciasFuturasSolicitud('7', 'Acuerdo', [
            new VigenciaFutura('2027', '33', 'F', 'P', 500.0),
        ])), '2026', $this->audit());

        $this->assertSame(42, $created['number']);
        $header = $this->db->table('plan_solicitud_cdp')->where('id', $created['id'])->first();
        $this->assertSame(['2026', '2026-12-18', '2026-12-31', 'S', '2026-12-01', '7', 500.0], [
            $header->vigencia, $header->fecha_solicitud, $header->fecha_vencimiento, $header->estado, $header->fecha_acto,
            $header->numero_vigencia_futura, (float) $header->total_vigencia_futura,
        ]);
        $this->assertSame([[3, 345, self::PROGRAM, 600.0], [3, 0, '', 300.0]], $this->db->table('plan_solicitud_cdp_det')->where('id_solicitud_cdp', $created['id'])->orderBy('id')->get()
            ->map(fn ($row): array => [(int) $row->tipo_presupuesto, (int) $row->id_bpin, $row->indicador, (float) $row->valor])->all());
        $this->assertSame(1, $this->db->table('plan_solicitud_cdp_vigencias_futuras')->where('solicitud_id', $created['id'])->count());
        $this->assertSame(['2', 'Crear', '42'], array_values(array_map('strval', (array) $this->db->table('ccpet_auditoria')->first(['ccpet_funciones_id', 'accion', 'consecutivo']))));
        $detail = $this->auditDetail();
        $this->assertContains('Solicitud|42 de 2026', $detail['cabecera']);
        $this->assertContains('Fecha|2026-12-18', $detail['cabecera']);
        $this->assertContains('Vigencias futuras|2027 33 P F 500.00', $detail['cabecera']);
        $this->assertSame('Valor', end($detail['detalle']['columnas']));
        $this->assertCount(2, $detail['detalle']['contenido']);
        $this->assertStringEndsWith('|600.00', $detail['detalle']['contenido'][0]);
    }

    /**
     * The detail of the last `auditoria` entry, as the audit report reads it.
     *
     * @return array{cabecera: list<string>, detalle: array{columnas: list<string>, contenido: list<string>}}
     */
    private function auditDetail(): array
    {
        return json_decode((string) $this->db->table('auditoria')->orderByDesc('id')->value('detalle'), true);
    }

    public function test_only_a_pending_request_dates_the_earliest_new_one(): void
    {
        $this->seedRequest(['fecha_solicitud' => '2026-12-30', 'estado' => 'N']);
        $this->seedRequest(['id' => 2, 'consecutivo' => 367, 'fecha_solicitud' => '2026-12-19']);

        $this->expectExceptionMessage('La fecha de solicitud debe ser igual o mayor a la ultima solicitud de CDP creada');
        $this->recorder()->create($this->request([$this->operatingLine()]), '2026', $this->audit());
    }

    public function test_the_lines_on_one_budget_line_may_not_ask_for_more_than_its_balance_counting_pending_requests(): void
    {
        $this->seedRequest();
        $this->seedRequestLine(['valor' => 300]);

        $this->expectExceptionMessage('El valor no puede ser mayor al saldo: el rubro '.self::PROJECT.' / '.self::PROGRAM.' - '.self::SOURCE.' tiene $700.00 y se piden $800.00.');
        $this->recorder()->create($this->request([
            $this->investmentLineWith(500), $this->investmentLineWith(300, ['cpc' => '96221']),
        ]), '2026', $this->audit());
    }

    /**
     * @return array<string, array{\Closure(self): list<LineaSolicitud>, string}>
     */
    public static function refusedLines(): array
    {
        return [
            'duplicated' => [fn (self $test): array => [$test->operatingLine(), $test->operatingLine(5)], 'Este detalle ya ha sido agregado'],
            'no account' => [fn (self $test): array => [$test->operatingLine(5, ['account' => ''])], 'Falta incluir valor CCPET. '],
            'no source' => [fn (self $test): array => [$test->operatingLine(5, ['source' => ''])], 'Todos los campos con (*) son obligatorios'],
            'no value' => [fn (self $test): array => [$test->operatingLine(0)], 'Todos los campos con (*) son obligatorios'],
            'no cpc' => [fn (self $test): array => [$test->investmentLineWith(5, ['cpc' => ''])], 'Falta incluir el cpc'],
            'cpc with longer codes under it' => [fn (self $test): array => [$test->investmentLineWith(5, ['cpc' => '96330'])], 'Código CPC equivocado. Escoja el código CPC del último nivel (96330 tiene códigos más largos).'],
            'unknown project' => [fn (self $test): array => [$test->investmentLineWith(5, ['project' => '999'])], 'El proyecto 999 no existe en la vigencia 2026.'],
        ];
    }

    /**
     * @param  \Closure(self): list<LineaSolicitud>  $lines
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('refusedLines')]
    public function test_it_refuses_the_lines_the_legacy_screen_refused_and_saves_nothing(\Closure $lines, string $message): void
    {
        $this->seed('ccpetprogramarclasificadoresgastos', ['cuenta' => self::INVESTMENT_ACCOUNT, 'clasificadores' => '3']);
        $this->seed('ccpetservicios', ['grupo' => '9633099', 'padre' => '9633', 'titulo' => 'Otros', 'ciiu' => '', 'cpc' => '', 'version' => 1, 'concuipocpc' => '']);

        try {
            $this->recorder()->create($this->request($lines($this)), '2026', $this->audit());
            $this->fail('The request was saved.');
        } catch (InvalidSolicitudCdp $e) {
            $this->assertSame($message, $e->getMessage());
        }
        $this->assertSame(0, $this->db->table('plan_solicitud_cdp')->count());
    }

    public function test_sectors_19_and_22_need_their_sectoral_codes_in_a_regional_general_entity(): void
    {
        $this->db->table('configbasica')->update(['orden' => 'Dptal']);
        $line = $this->investmentLineWith(5, ['program' => '190105300']);

        $this->expectExceptionMessage('El detalle sectorial debe ser distinto a 0');
        $this->recorder()->create($this->request([$line]), '2026', $this->audit());
    }

    public function test_an_edit_changes_the_date_expiry_purpose_future_years_and_lines_counting_the_balance_without_its_own_lines(): void
    {
        $this->seedRequest(['consecutivo' => 10, 'fecha_solicitud' => '2026-12-01']);
        $this->seedRequestLine(['valor' => 900]);

        $this->recorder()->update($this->edit('2026-12-02', 'Otro objeto', [
            $this->investmentLineWith(950), $this->operatingLine(100),
        ]), $this->audit());

        $header = $this->db->table('plan_solicitud_cdp')->first();
        $this->assertSame(['2026-12-02', '2026-12-31', 'Otro objeto'], [$header->fecha_solicitud, $header->fecha_vencimiento, $header->objeto]);
        $this->assertSame([0, 3, 10, 'S'], [(int) $header->id_paa, (int) $header->tipo_presupuesto, (int) $header->consecutivo, $header->estado]);
        $this->assertSame([950.0, 100.0], $this->db->table('plan_solicitud_cdp_det')->orderBy('id')->pluck('valor')->map(fn ($value): float => (float) $value)->all());
        $this->assertSame(['Update', '10'], array_values((array) $this->db->table('ccpet_auditoria')->first(['accion', 'consecutivo'])));
        $detail = $this->auditDetail();
        $this->assertContains('Fecha|2026-12-01 → 2026-12-02', $detail['cabecera']);
        $this->assertContains('Objeto|Apertura navideña → Otro objeto', $detail['cabecera']);
        $this->assertNotContains('Estado|S → S', $detail['cabecera']);
        $this->assertSame('Cambio', $detail['detalle']['columnas'][0]);
        $this->assertSame(['Eliminada', 'Agregada', 'Agregada'], array_map(fn (string $row): string => explode('|', $row)[0], $detail['detalle']['contenido']));
    }

    public function test_a_request_saved_over_the_balance_may_lower_its_values_but_not_raise_them(): void
    {
        $this->seedRequest();
        $this->seedRequestLine(['valor' => 900]);
        $this->seedRequestLine(['cpc' => '96221', 'valor' => 600]);
        $edit = fn (array $lines): EdicionSolicitudCdp => $this->edit('2026-12-05', 'Apertura', $lines);

        $this->recorder()->update($edit([$this->investmentLineWith(900), $this->investmentLineWith(500, ['cpc' => '96221'])]), $this->audit());
        $this->assertSame(1400.0, (float) $this->db->table('plan_solicitud_cdp_det')->sum('valor'));

        $this->expectExceptionMessage('tiene $1,000.00 y se piden $1,450.00.');
        $this->recorder()->update($edit([$this->investmentLineWith(950), $this->investmentLineWith(500, ['cpc' => '96221'])]), $this->audit());
    }

    public function test_an_edit_without_lines_leaves_them_and_may_change_an_approved_request(): void
    {
        $this->seedRequest(['estado' => 'A']);
        $this->seedRequestLine(['valor' => 900]);

        $this->recorder()->update(new EdicionSolicitudCdp(1, '2026-12-05', 'Apertura', new VigenciasFuturasSolicitud()), $this->audit());

        $this->assertSame(1, $this->db->table('plan_solicitud_cdp_det')->count());
    }

    public function test_the_lines_of_a_request_with_a_cdp_cannot_change(): void
    {
        $this->seedRequest(['estado' => 'A']);
        $this->seed('ccpet_solicitud_cdp', ['id_solicitud_cdp' => 1, 'vigencia' => '2026', 'consecutivo' => 9]);
        $this->seedCdpHeader(['consvigencia' => 9]);

        $this->expectExceptionMessage('Los rubros de la solicitud 366 no se pueden cambiar: ya tiene CDP.');
        $this->recorder()->update($this->edit('2026-12-05', 'Apertura', [$this->operatingLine()]), $this->audit());
    }

    public function test_an_edited_date_stays_between_the_neighbour_requests_that_are_not_annulled(): void
    {
        $this->seedRequest(['consecutivo' => 10, 'fecha_solicitud' => '2026-12-05']);
        $this->seedRequest(['id' => 2, 'consecutivo' => 11, 'fecha_solicitud' => '2026-12-10', 'estado' => 'N']);
        $this->seedRequest(['id' => 3, 'consecutivo' => 12, 'fecha_solicitud' => '2026-12-12']);

        $this->assertSame(['fecha_minima' => null, 'fecha_maxima' => '2026-12-12'], $this->recorder()->dateRange('2026', 10));
        $this->assertSame(['fecha_minima' => '2026-12-05', 'fecha_maxima' => null], $this->recorder()->dateRange('2026', 12));
        $this->recorder()->update(new EdicionSolicitudCdp(1, '2026-12-11', 'Apertura', new VigenciasFuturasSolicitud()), $this->audit());
        $this->expectExceptionMessage('La fecha de solicitud no puede ser posterior a la de la solicitud Nº 12 (2026-12-12)');
        $this->recorder()->update(new EdicionSolicitudCdp(1, '2026-12-13', 'Apertura', new VigenciasFuturasSolicitud()), $this->audit());
    }

    public function test_only_a_pending_request_without_a_cdp_is_annulled_and_the_screen_is_told_why(): void
    {
        $this->seedRequest();
        $this->seedRequest(['id' => 2, 'consecutivo' => 367, 'estado' => 'A']);
        $this->seed('ccpet_solicitud_cdp', ['id_solicitud_cdp' => 2, 'vigencia' => '2026', 'consecutivo' => 9]);
        $this->seedCdpHeader(['consvigencia' => 9]);

        $this->assertNull($this->recorder()->refusal(1));
        $this->assertSame('La solicitud 367 ya tiene el CDP 9.', $this->recorder()->refusal(2));
        $this->recorder()->annul(1, $this->audit());

        $this->assertSame('N', $this->db->table('plan_solicitud_cdp')->where('id', 1)->value('estado'));
        $this->assertContains('Estado|S → N', $this->auditDetail()['cabecera']);
        $this->assertSame('La solicitud 366 ya está anulada.', $this->recorder()->refusal(1));
        $this->expectExceptionMessage('La solicitud 367 ya tiene el CDP 9.');
        $this->recorder()->annul(2, $this->audit());
    }

    public function test_un_rubro_de_un_certificado_guarda_de_cual_sale_y_solo_pide_lo_que_le_queda(): void
    {
        $this->certificado(1, [400, 200]);
        $delCertificado = fn (float $valor, string $cpc = '96220'): LineaSolicitud => $this->investmentLineWith($valor, ['certificate' => '1', 'cpc' => $cpc]);

        $primera = $this->recorder()->create($this->request([$delCertificado(350), $delCertificado(50, '96221')]), '2026', $this->audit());

        $this->assertSame([1, 1], $this->db->table('plan_solicitud_cdp_det')->pluck('certificado_id')->map(intval(...))->all());
        $this->assertContains('Certificado de proyecto (id)', $this->auditDetail()['detalle']['columnas']);
        $this->assertSame('Al certificado de proyecto 51 le quedan $200.00 por solicitar del rubro '.self::PROJECT.' / '.self::PROGRAM.' - '.self::SOURCE.' y se piden $250.00.', $this->refusalOf([$delCertificado(250)]));

        // Al editarla, lo suyo no cuenta como pedido; al anularla, queda libre.
        $this->recorder()->update($this->edit('2026-12-18', 'Apertura', [$delCertificado(600)]), $this->audit());
        $this->recorder()->annul($primera['id'], $this->audit());
        $this->recorder()->create($this->request([$delCertificado(600)]), '2026', $this->audit());
        $this->assertSame(2, $this->db->table('plan_solicitud_cdp')->count());
    }

    public function test_rechaza_un_certificado_que_no_respalda_el_rubro(): void
    {
        $this->certificado(1);
        $this->certificado(2, [600], ['estado' => 'N']);
        $this->certificado(3, [600], ['vigencia' => '2025']);
        $this->certificado(4, [600], ['fecha' => '2026-12-20']);
        $this->certificado(5);
        $linea = fn (int $certificado, array $cambios = []): LineaSolicitud => $this->investmentLineWith(100, ['certificate' => (string) $certificado, ...$cambios]);

        $this->assertSame('Uno de los certificados de proyecto no existe. Quítelo de la solicitud.', $this->refusalOf([$linea(9)]));
        $this->assertSame('El certificado de proyecto 52 está anulado. Quítelo de la solicitud.', $this->refusalOf([$linea(2)]));
        $this->assertSame('El certificado de proyecto 53 es de 2025 y la solicitud es de 2026.', $this->refusalOf([$linea(3)]));
        $this->assertSame('La fecha de la solicitud no puede ser anterior a la del certificado de proyecto 54 (20/12/2026).', $this->refusalOf([$linea(4)]));
        $this->seed('ccpproyectospresupuesto_presupuesto', ['codproyecto' => 345, 'id_fuente' => '1.9', 'medio_pago' => 'CSF', 'rubro' => '', 'clasificacion' => 0, 'seccion' => '', 'divicion' => '', 'grupo' => '', 'clase' => '', 'subclase' => '', 'subproducto' => '', 'identidad' => 0, 'nitentidad' => '', 'codigocuin' => '', 'valorcsf' => 1000, 'valorssf' => 0, 'estado' => 'S', 'indicador_producto' => self::PROGRAM, 'metas' => '', 'politicas_publicas' => '', 'vigencia_gasto' => '1', 'detalle_sectorial' => '']);
        $this->assertSame('El certificado de proyecto 51 no tiene el rubro '.self::PROJECT.' / '.self::PROGRAM.' - 1.9.', $this->refusalOf([$linea(1, ['source' => '1.9'])]));
        $this->assertStringContainsString('no sale del mismo certificado', $this->refusalOf([$linea(1), $linea(5)]));
        $this->assertSame(0, $this->db->table('plan_solicitud_cdp')->count());
    }

    public function test_con_cdp_la_fecha_tampoco_queda_antes_del_certificado(): void
    {
        $this->certificado(1);
        $this->seedRequest(['estado' => 'A']);
        $this->seedRequestLine(['certificado_id' => 1]);

        $this->expectExceptionMessage('anterior a la del certificado de proyecto 51');
        $this->recorder()->update(new EdicionSolicitudCdp(1, '2026-11-30', 'Apertura', new VigenciasFuturasSolicitud()), $this->audit());
    }

    public function test_un_contrato_guarda_su_certificado_del_plan_y_solo_pide_lo_que_le_queda(): void
    {
        $this->certificadoPaa(1, 500);
        $contrato = fn (float $valor): NuevaSolicitudCdp => $this->request([$this->operatingLine($valor)], procurementCertificate: 1);

        $creada = $this->recorder()->create($contrato(300), '2026', $this->audit());

        $guardada = $this->db->table('plan_solicitud_cdp')->where('id', $creada['id'])->first();
        $this->assertSame([7, 1, '0000-00-00'], [(int) $guardada->id_paa, (int) $guardada->certificado_paa_id, $guardada->fecha_acto]);
        $this->assertContains('Certificado del PAA (id)|1', $this->auditDetail()['cabecera']);
        $this->assertSame('Al certificado del plan de adquisiciones 301 le quedan $200.00 por solicitar y se piden $250.00. Modifique primero el plan anual de adquisiciones, o acepte continuar por menor valor.', $this->refusalOf([$this->operatingLine(250)], 1));

        // Al editarla, lo suyo no cuenta como pedido; al anularla, queda libre.
        $edicion = fn (NuevaSolicitudCdp $pedido): EdicionSolicitudCdp => new EdicionSolicitudCdp($creada['id'], '2026-12-18', 'Apertura', new VigenciasFuturasSolicitud(), $pedido);
        $this->recorder()->update($edicion($contrato(500)), $this->audit());
        $this->recorder()->annul($creada['id'], $this->audit());
        $otra = $this->recorder()->create($contrato(500), '2026', $this->audit());

        // Si pasa a acto administrativo, suelta el certificado y el plan.
        $this->recorder()->update(new EdicionSolicitudCdp($otra['id'], '2026-12-18', 'Apertura', new VigenciasFuturasSolicitud(), $this->request([$this->operatingLine(500)])), $this->audit());
        $guardada = $this->db->table('plan_solicitud_cdp')->where('id', $otra['id'])->first();
        $this->assertSame([0, 0], [(int) $guardada->id_paa, (int) $guardada->certificado_paa_id]);
    }

    public function test_por_menor_valor_del_plan_solo_sigue_si_se_acepta_justo_lo_que_falta_y_queda_en_la_auditoria(): void
    {
        $this->certificadoPaa(1, 500);
        $contrato = fn (float $valor, float $aceptado = 0): NuevaSolicitudCdp => $this->request([$this->operatingLine($valor)], procurementCertificate: 1, acceptedShortfall: $aceptado);
        $edicion = fn (int $id, NuevaSolicitudCdp $pedido): EdicionSolicitudCdp => new EdicionSolicitudCdp($id, '2026-12-18', 'Apertura', new VigenciasFuturasSolicitud(), $pedido);
        $aceptado = static fn (string $quedaban, string $piden, string $faltan): string => "PAA por menor valor|El usuario aceptó continuar: al certificado 301 le quedaban {$quedaban}, se piden {$piden} y faltan {$faltan}";

        $primera = $this->recorder()->create($contrato(300), '2026', $this->audit());
        $this->assertStringNotContainsString('PAA por menor valor', implode("\n", $this->auditDetail()['cabecera']));

        $this->assertStringContainsString('le quedan $200.00 por solicitar', $this->refusalOf([$this->operatingLine(250)], 1, 40));
        $this->recorder()->create($contrato(250, 50), '2026', $this->audit());
        $this->assertContains($aceptado('200.00', '250.00', '50.00'), $this->auditDetail()['cabecera']);

        // Ya no le queda nada: otra no lo puede escoger, pero la que lo tiene se puede editar.
        $this->assertSame('El certificado del plan de adquisiciones 301 ya se solicitó completo. Escoja otro.', $this->refusalOf([$this->operatingLine(10)], 1, 10));
        $this->recorder()->update($edicion($primera['id'], $contrato(260, 10)), $this->audit());
        $this->assertContains($aceptado('250.00', '260.00', '10.00'), $this->auditDetail()['cabecera']);
    }

    public function test_rechaza_un_certificado_del_plan_que_no_respalda_el_contrato(): void
    {
        $this->certificadoPaa(1);
        $this->certificadoPaa(2, cambios: ['estado' => 'N']);
        $this->certificadoPaa(3, cambios: ['vigencia' => '2025']);
        $this->certificadoPaa(4, cambios: ['fecha' => '2026-12-20']);
        $this->certificadoPaa(5, cambios: ['codigo_paa' => 99]);
        $linea = [$this->operatingLine(100)];

        $this->assertSame('El certificado del plan de adquisiciones no existe. Escoja otro.', $this->refusalOf($linea, 9));
        $this->assertSame('El certificado del plan de adquisiciones 302 está anulado. Escoja otro.', $this->refusalOf($linea, 2));
        $this->assertSame('El certificado del plan de adquisiciones 303 es de 2025 y la solicitud es de 2026.', $this->refusalOf($linea, 3));
        $this->assertSame('La fecha de la solicitud no puede ser anterior a la del certificado del plan de adquisiciones 304 (20/12/2026).', $this->refusalOf($linea, 4));
        $this->assertSame('El certificado del plan de adquisiciones 305 es del código 99, que ya no está en el plan.', $this->refusalOf($linea, 5));
        $this->assertSame(0, $this->db->table('plan_solicitud_cdp')->count());
    }

    public function test_un_contrato_de_inversion_sin_certificado_de_proyecto_solo_sigue_si_se_acepta_y_un_acto_no_lo_pide(): void
    {
        $this->certificadoPaa(1);
        $this->certificado(1);
        $suelto = $this->investmentLineWith(100);

        $this->assertSame('El rubro '.self::PROJECT.' / '.self::PROGRAM.' - '.self::SOURCE.' no sale de un certificado de proyecto. Solicite primero el certificado del banco de proyectos en Planeación, o acepte continuar sin él.', $this->refusalOf([$suelto], 1));
        $this->assertSame(0, $this->db->table('plan_solicitud_cdp')->count());
        $this->assertSame('', $this->refusalOf([$this->investmentLineWith(100, ['certificate' => '1'])], 1));
        $this->assertStringNotContainsString('sin certificado de proyecto', implode("\n", $this->auditDetail()['cabecera']));
        $this->assertSame('', $this->refusalOf([$suelto]));
        $this->assertStringNotContainsString('sin certificado de proyecto', implode("\n", $this->auditDetail()['cabecera']));
    }

    public function test_aceptar_un_contrato_sin_certificado_de_proyecto_queda_en_la_auditoria_al_crear_y_al_editar(): void
    {
        $this->certificadoPaa(1);
        $contrato = fn (float $valor, bool $aceptado = true): NuevaSolicitudCdp => $this->request([$this->investmentLineWith($valor)], procurementCertificate: 1, acceptedUncertified: $aceptado);
        $edicion = fn (int $id, NuevaSolicitudCdp $pedido): EdicionSolicitudCdp => new EdicionSolicitudCdp($id, '2026-12-18', 'Apertura', new VigenciasFuturasSolicitud(), $pedido);
        $detalle = static fn (string $valor): string => "Inversión sin certificado de proyecto|El usuario aceptó continuar con 1 rubro(s) por {$valor}: ".self::PROJECT.' / '.self::PROGRAM.' - '.self::SOURCE." por {$valor}";

        $creada = $this->recorder()->create($contrato(100), '2026', $this->audit());
        $this->assertContains($detalle('100.00'), $this->auditDetail()['cabecera']);

        $this->recorder()->update($edicion($creada['id'], $contrato(120)), $this->audit());
        $this->assertContains($detalle('120.00'), $this->auditDetail()['cabecera']);

        // Cada edición lo pide otra vez.
        $this->expectExceptionMessage('o acepte continuar sin él');
        $this->recorder()->update($edicion($creada['id'], $contrato(130, false)), $this->audit());
    }

    public function test_con_cdp_la_fecha_tampoco_queda_antes_del_certificado_del_plan(): void
    {
        $this->certificadoPaa(1);
        $this->seedRequest(['estado' => 'A', 'certificado_paa_id' => 1]);

        $this->expectExceptionMessage('anterior a la del certificado del plan de adquisiciones 301');
        $this->recorder()->update(new EdicionSolicitudCdp(1, '2026-10-31', 'Apertura', new VigenciasFuturasSolicitud()), $this->audit());
    }

    /**
     * El mensaje con que se rechaza crear una solicitud con esos rubros, o ''
     * si se guarda; con certificado del plan, por contrato.
     *
     * @param  list<LineaSolicitud>  $lines
     */
    private function refusalOf(array $lines, int $procurementCertificate = 0, float $acceptedShortfall = 0): string
    {
        try {
            $this->recorder()->create($this->request($lines, procurementCertificate: $procurementCertificate, acceptedShortfall: $acceptedShortfall), '2026', $this->audit());
        } catch (InvalidSolicitudCdp $e) {
            return $e->getMessage();
        }

        return '';
    }

    /**
     * An edit of all of request 1, as the screen posts it while it is pending.
     *
     * @param  list<LineaSolicitud>  $lines
     */
    private function edit(string $date, string $purpose, array $lines): EdicionSolicitudCdp
    {
        return new EdicionSolicitudCdp(1, $date, $purpose, new VigenciasFuturasSolicitud(), $this->request($lines, date: $date, purpose: $purpose));
    }

    /**
     * Por acto administrativo; con certificado del plan de adquisiciones, por contrato.
     *
     * @param  list<LineaSolicitud>  $lines
     */
    private function request(array $lines, ?VigenciasFuturasSolicitud $futureYears = null, string $date = '2026-12-18', string $purpose = 'Apertura', int $procurementCertificate = 0, float $acceptedShortfall = 0, bool $acceptedUncertified = false): NuevaSolicitudCdp
    {
        $isContract = $procurementCertificate !== 0;

        return new NuevaSolicitudCdp($date, 4, $procurementCertificate, '3', '', '33', $isContract ? NuevaSolicitudCdp::CONTRACT : NuevaSolicitudCdp::ADMINISTRATIVE_ACT, $isContract ? 4 : 0, $isContract ? '' : '45', $isContract ? null : '2026-12-01', $purpose, $lines, $futureYears ?? new VigenciasFuturasSolicitud(), $acceptedShortfall, $acceptedUncertified);
    }

    private function recorder(): SolicitudCdpRecorder
    {
        return new SolicitudCdpRecorder($this->db, new SaldoSolicitudQuery($this->db), new SolicitudCdpCatalog($this->db));
    }
}
