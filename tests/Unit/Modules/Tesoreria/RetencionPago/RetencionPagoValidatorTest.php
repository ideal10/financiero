<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RetencionPago;

use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use Modules\Tesoreria\RetencionPago\RetencionPago;
use Modules\Tesoreria\RetencionPago\RetencionPagoLinea;
use Modules\Tesoreria\RetencionPago\RetencionPagoValidator;
use PHPUnit\Framework\TestCase;

final class RetencionPagoValidatorTest extends TestCase
{
    use WithholdingTables;

    public function test_every_code_has_to_exist_in_its_catalog(): void
    {
        $this->withholdingDatabase();
        $validator = new RetencionPagoValidator($this->catalog());
        $validator->assertValid($this->withholding($this->line()));
        $validator->assertValid($this->withholding($this->line(account: '1.1.02-001', classifierAccount: '1234567', section: '')));

        foreach ([
            'el concepto de causación 20 no existe.' => $this->line(causation: '20'),
            'el concepto de ingreso 10 no existe.' => $this->line(income: '10'),
            'el concepto SGR 99 no existe.' => $this->line(sgr: '99'),
            'la cuenta presupuestal 1.9 no existe o no está seleccionada.' => $this->line(account: '1.9'),
            'la cuenta presupuestal 1.1.01 requiere cuenta de CUIN.' => $this->line(classifierAccount: ''),
            'la cuenta clasificadora C-0 no existe en CUIN.' => $this->line(classifierAccount: 'C-0'),
            'la fuente 9.9 no existe.' => $this->line(source: '9.9'),
            'la sección presupuestal 17 no existe o no está activa.' => $this->line(section: '17'),
        ] as $message => $line) {
            try {
                $validator->assertValid($this->withholding($this->line(), $line));
                $this->fail('Se aceptó: '.$message);
            } catch (InvalidRetencionPago $e) {
                $this->assertSame('Detalle 2: '.$message, $e->getMessage());
            }
        }
    }

    public function test_title_accounts_and_classifiers_that_do_not_apply_are_refused(): void
    {
        $con = $this->withholdingDatabase();
        $con->query("INSERT INTO cuentasingresosccpetseleccionadas (codigo) VALUES ('1.1')");
        $con->query("DELETE FROM ccpetprogramarclasificadores WHERE cuenta = '1.1.01'");
        $validator = new RetencionPagoValidator($this->catalog());

        foreach ([
            'la cuenta presupuestal 1.1 es de título; elija una de detalle.' => $this->line(account: '1.1'),
            'la cuenta presupuestal 1.1.01 no lleva cuenta clasificadora.' => $this->line(),
        ] as $message => $line) {
            try {
                $validator->assertValid($this->withholding($line));
                $this->fail('Se aceptó: '.$message);
            } catch (InvalidRetencionPago $e) {
                $this->assertSame('Detalle 1: '.$message, $e->getMessage());
            }
        }
    }

    private function withholding(RetencionPagoLinea ...$lines): RetencionPago
    {
        return new RetencionPago('ICA', 1.0, false, false, false, array_values($lines));
    }

    private function line(string $causation = '10', string $income = '20', string $sgr = '', string $account = '1.1.01', string $classifierAccount = 'C-1', string $source = '1.2.1', string $section = '16'): RetencionPagoLinea
    {
        return new RetencionPagoLinea($causation, $income, $sgr, 50.0, 'M', $account, $classifierAccount, $source, $section);
    }
}
