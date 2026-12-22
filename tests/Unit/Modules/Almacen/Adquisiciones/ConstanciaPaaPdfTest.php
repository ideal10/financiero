<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use App\Pdf\Issuer;
use App\Pdf\Signatory;
use Modules\Almacen\Adquisiciones\ConstanciaPaaPdf;
use Modules\Almacen\Adquisiciones\Paa;
use PHPUnit\Framework\TestCase;

final class ConstanciaPaaPdfTest extends TestCase
{
    public function test_it_states_the_entry_is_registered_and_reserves_nothing(): void
    {
        $pdf = new ConstanciaPaaPdf(new Issuer('Municipio', '1'), self::paa(), '22/12/2026', signatories: [new Signatory('ANA RUIZ', 'ALMACENISTA')]);
        $pdf->setCompression(false);
        $pages = $pdf->render()->getNumPages();
        $output = $pdf->Output('', 'S');

        $this->assertSame(1, $pages);
        $this->assertSame('Que en el plan anual de adquisiciones de la vigencia 2026 se encuentra creado en el sistema el PAA número 12, con fecha de creación 08/01/2026 y los siguientes datos:', $pdf->statement());
        $this->assertStringContainsString('No es un certificado ni reserva saldo', ConstanciaPaaPdf::DISCLAIMER);
        $this->assertStringContainsString('ANA RUIZ', $output);
        $this->assertStringContainsString('1,000.50', $output);
    }

    public function test_an_annulled_entry_with_a_long_description_says_so(): void
    {
        $pdf = new ConstanciaPaaPdf(new Issuer('', ''), self::paa(['estado' => 'N', 'descripcion' => str_repeat('Asesoría ', 88)]), '22/12/2026', voidedStamp: dirname(__DIR__, 5).'/assets/img/anulado.png');

        $this->assertStringContainsString('registrado y anulado', $pdf->statement());
        $this->assertSame(1, $pdf->render()->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private static function paa(array $changes = []): Paa
    {
        return Paa::fromRow([
            'id' => 20, 'codplan' => '12', 'vigencia' => '2026', 'estado' => 'S', 'fecharegistro' => '2026-01-08', 'fechaestinicio' => '2026-02-01', 'duracionest' => '3', 'dias' => 0,
            'descripcion' => 'ASESORÍA', 'modalidad' => '12', 'metodo' => 'CONTRATACION_DIRECTA', 'fuente' => '1', 'origen' => 'Recursos propios', 'valortotalest' => 1000.5, 'valorestvigactual' => 500,
            'requierevigfut' => 'No', 'estadovigfut' => 'NA', 'contacto_respon' => 'ANA RUIZ-HACIENDA', 'codigosunspsc' => '80111701', ...$changes,
        ]);
    }
}
