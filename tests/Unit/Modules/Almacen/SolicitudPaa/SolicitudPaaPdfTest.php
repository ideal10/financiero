<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\SolicitudPaa;

use App\Pdf\Issuer;
use App\Pdf\Signatory;
use Modules\Almacen\SolicitudPaa\EstadoSolicitudPaa;
use Modules\Almacen\SolicitudPaa\SolicitantePaa;
use Modules\Almacen\SolicitudPaa\SolicitudPaa;
use Modules\Almacen\SolicitudPaa\SolicitudPaaPdf;
use Modules\Almacen\SolicitudPaa\TipoSolicitudPaa;
use PHPUnit\Framework\TestCase;

final class SolicitudPaaPdfTest extends TestCase
{
    /** The title band as TCPDF writes its fill. */
    private const string YELLOW = '1.000000 1.000000 0.450980 rg';

    private const array NO_CHANGES = ['cambios' => [], 'codigos_agregados' => [], 'codigos_quitados' => []];

    public function test_a_certificate_request_has_a_yellow_title_and_is_signed_by_the_employee_and_the_keeper(): void
    {
        $output = $this->rendered($this->pdf(TipoSolicitudPaa::Certificate, [['code' => '80111701', 'name' => 'Personal']], self::NO_CHANGES, [new Signatory('DIEGO MORA', 'ALMACENISTA MUNICIPAL')]));

        foreach (['SOLICITUD DE CERTIFICADO DEL PAA', 'NO ES EL CERTIFICADO', '$200.50', '03/02/2027', '80111701', 'Para estudios', '15/01/2027', 'SOLICITA', 'ANA RUIZ', 'SECRETARIA DE HACIENDA', 'ALMACENISTA', 'DIEGO MORA', self::YELLOW] as $text) {
            $this->assertStringContainsString($text, $output);
        }
    }

    public function test_a_modification_request_prints_what_changes(): void
    {
        $output = $this->rendered($this->pdf(TipoSolicitudPaa::Modification, [], [
            'cambios' => [['label' => 'Fecha estimada de inicio', 'before' => '2027-01-15', 'after' => '2027-03-01']],
            'codigos_agregados' => [['code' => '72154000', 'name' => 'Clase']],
            'codigos_quitados' => [],
        ]));

        foreach (['SOLICITUD DE MODIFICACI', 'SOLO CAMBIA CUANDO SE APRUEBE', 'Ajuste del plan', '01/03/2027', 'se piden agregar', '72154000', self::YELLOW] as $text) {
            $this->assertStringContainsString($text, $output);
        }
        $this->assertStringNotContainsString('se piden quitar', $output);
    }

    public function test_without_employee_or_keeper_it_leaves_both_cards_to_sign_by_hand(): void
    {
        $output = $this->rendered($this->pdf(TipoSolicitudPaa::Certificate, array_fill(0, 60, ['code' => '80111701', 'name' => 'Personal']), self::NO_CHANGES, employee: null, status: EstadoSolicitudPaa::Annulled));

        $this->assertGreaterThan(1, preg_match_all('#/Type /Page\b#', $output));
        $this->assertSame([2, 2], [substr_count($output, '(Nombre)'), substr_count($output, '(Cargo)')]);
    }

    private function rendered(SolicitudPaaPdf $pdf): string
    {
        $pdf->setCompression(false);
        $pdf->setFontSubsetting(false);

        return $pdf->render()->Output('', 'S');
    }

    /**
     * @param  list<array{code: string, name: string}>  $products
     * @param  array{cambios: list<array{label: string, before: string, after: string}>, codigos_agregados: list<array{code: string, name: string}>, codigos_quitados: list<array{code: string, name: string}>}  $changes
     * @param  list<Signatory>  $keepers
     */
    private function pdf(
        TipoSolicitudPaa $type,
        array $products,
        array $changes,
        array $keepers = [],
        ?SolicitantePaa $employee = new SolicitantePaa('52001', 'ANA RUIZ', 4, 'Secretaria de Hacienda'),
        EstadoSolicitudPaa $status = EstadoSolicitudPaa::Pending,
    ): SolicitudPaaPdf {
        $request = new SolicitudPaa(
            id: 1,
            number: '3',
            fiscalYear: '2027',
            type: $type,
            planId: 4,
            status: $status,
            requesterId: 3,
            requesterName: 'jdoe',
            createdAt: '2027-02-01 08:00:00',
            value: 200.5,
            certificateDate: '2027-02-03',
            complement: 'Para estudios',
            reason: 'Ajuste del plan',
            reviewerName: '',
            reviewedAt: '',
            remark: '',
            certificateId: null,
            employee: $employee,
        );

        return new SolicitudPaaPdf(
            new Issuer('Municipio', '1'),
            $request,
            '11',
            ['Fecha estimada de inicio' => '2027-01-15', 'Descripción' => 'Asesoría', 'Modalidad' => 'Contratación directa', 'Responsable' => 'Ana Ruiz'],
            $products,
            $changes,
            voidedStamp: dirname(__DIR__, 5).'/assets/img/anulado.png',
            keepers: $keepers,
        );
    }
}
