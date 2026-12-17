<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Traslados;

use App\Pdf\Signatory;
use Modules\Presupuesto\Traslados\TransferCertificate;
use PHPUnit\Framework\TestCase;

final class TransferCertificateTest extends TestCase
{
    public function test_it_reads_the_form_posted_by_the_transfer_screen(): void
    {
        $signatory = new Signatory('ANA PÉREZ', 'SECRETARIA DE HACIENDA');

        $certificate = TransferCertificate::fromRequest($this->post(), [$signatory]);

        $this->assertSame('120', $certificate->number);
        $this->assertSame('ACUERDO 015 DE 2026', $certificate->administrativeAct);
        $this->assertSame('02/12/2026', $certificate->date);
        $this->assertSame('2026', $certificate->fiscalYear);
        $this->assertSame('ACTIVO', $certificate->status);
        $this->assertSame('mil quinientos pesos', $certificate->amountInWords);
        $this->assertSame([$signatory], $certificate->signatories);
        $this->assertCount(2, $certificate->lines);

        $credited = $certificate->lines[0];
        $this->assertSame('Inversión', $credited->expenseType);
        $this->assertSame('2.3.2 - Servicios', $credited->account);
        $this->assertSame(1500.0, $credited->credit);
        $this->assertSame(0.0, $credited->counterCredit);
        $this->assertSame(1500.0, $certificate->lines[1]->counterCredit);
    }

    public function test_totals_add_each_column_on_its_own(): void
    {
        $post = $this->post();
        $post['valorIngreso'][] = '250.5';
        $post['valorGasto'][] = '0';
        foreach (['tipoCuenta', 'tipoGasto', 'cuenta'] as $field) {
            $post[$field][] = 'x';
        }

        $certificate = TransferCertificate::fromRequest($post);

        $this->assertSame(1750.5, $certificate->totalCredit());
        $this->assertSame(1500.0, $certificate->totalCounterCredit());
    }

    public function test_the_amount_accepts_the_screen_currency_format(): void
    {
        $certificate = TransferCertificate::fromRequest(['valorAdicion' => '$30,561,967.50'] + $this->post());

        $this->assertSame(30561967.5, $certificate->transferAmount());
    }

    public function test_the_amount_falls_back_to_the_credited_total(): void
    {
        $certificate = TransferCertificate::fromRequest(['valorAdicion' => ''] + $this->post());

        $this->assertSame(1500.0, $certificate->transferAmount());
    }

    public function test_labels_without_a_catalog_name_lose_the_dangling_separator(): void
    {
        $certificate = TransferCertificate::fromRequest($this->post());

        $this->assertSame('', $certificate->lines[0]->project);
        $this->assertSame('1.2.1.0.00', $certificate->lines[0]->fundingSource);
        $this->assertSame('2024500010012 - Vías rurales', $certificate->lines[1]->project);
        $this->assertSame('Viáticos', $certificate->lines[1]->account);
    }

    public function test_missing_or_malformed_fields_give_an_empty_certificate(): void
    {
        $certificate = TransferCertificate::fromRequest(['tipoCuenta' => 'C', 'fecha' => ['x']]);

        $this->assertSame([], $certificate->lines);
        $this->assertSame('', $certificate->date);
        $this->assertSame(0.0, $certificate->transferAmount());
    }

    /**
     * @return array<string, mixed>
     */
    private function post(): array
    {
        return [
            'actoAdmId' => '120',
            'actoAdm' => ' ACUERDO 015 DE 2026 ',
            'fecha' => '02/12/2026',
            'vigencia' => '2026',
            'estado' => 'ACTIVO',
            'valorAdicion' => '1500',
            'letras' => 'mil quinientos pesos',
            'tipoCuenta' => ['C', 'R'],
            'tipoGasto' => ['Inversión', 'Inversión'],
            'secPresupuestal' => ['1 - Alcaldía', '1 - Alcaldía'],
            'medioPago' => ['CSF', 'CSF'],
            'vigGasto' => ['1 - Vigencia actual', '1 - Vigencia actual'],
            'proyecto' => [' - ', '2024500010012 - Vías rurales'],
            'programatico' => ['2402 - Vías', '2402 - Vías'],
            'cuenta' => ['2.3.2 - Servicios', ' - Viáticos'],
            'fuente' => ['1.2.1.0.00 - ', '1.2.1.0.00 - '],
            'valorIngreso' => ['1500', '0'],
            'valorGasto' => ['0', '1500'],
        ];
    }
}
