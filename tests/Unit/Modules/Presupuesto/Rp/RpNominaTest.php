<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use Modules\Presupuesto\Rp\InvalidRpNomina;
use Modules\Presupuesto\Rp\RpNomina;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RpNominaTest extends TestCase
{
    private const array INPUT = ['cdp' => '20', 'date' => '15/03/2026', 'contract' => ' LIQ-668 ', 'purpose' => ' Pago ', 'bank_accounts' => '{"10":" 111 ","020":null}'];

    public function test_it_reads_the_form(): void
    {
        $rp = RpNomina::fromInput(self::INPUT);

        $this->assertSame([20, '2026-03-15', '2026', 'LIQ-668', 'Pago'], [$rp->cdpNumber, $rp->date, $rp->fiscalYear(), $rp->contract, $rp->purpose]);
        $this->assertSame([10 => '111', '020' => ''], $rp->bankAccounts);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('wrongInputs')]
    public function test_it_refuses_missing_or_too_long_data(array $input, string $message): void
    {
        $this->expectException(InvalidRpNomina::class);
        $this->expectExceptionMessage($message);

        RpNomina::fromInput([...self::INPUT, ...$input]);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function wrongInputs(): iterable
    {
        yield 'sin CDP' => [['cdp' => ''], 'Falta escoger el CDP de nómina.'];
        yield 'CDP con texto' => [['cdp' => '20 OR 1'], 'Falta escoger el CDP de nómina.'];
        yield 'fecha que no existe' => [['date' => '31/02/2026'], 'La fecha del RP no es válida.'];
        yield 'sin contrato' => [['contract' => ' '], 'Escriba el contrato o la liquidación, en máximo 10 caracteres.'];
        yield 'contrato que no cabe' => [['contract' => 'LIQ-1234567'], 'Escriba el contrato o la liquidación, en máximo 10 caracteres.'];
        yield 'sin objeto' => [['purpose' => ''], 'Escriba el objeto del RP, en máximo 400 caracteres.'];
        yield 'objeto que no cabe' => [['purpose' => str_repeat('ñ', 401)], 'Escriba el objeto del RP, en máximo 400 caracteres.'];
        yield 'sin funcionarios' => [['bank_accounts' => '{}'], 'El CDP no tiene funcionarios por registrar.'];
        yield 'cuentas mal formadas' => [['bank_accounts' => 'x'], 'El CDP no tiene funcionarios por registrar.'];
    }
}
