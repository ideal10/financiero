<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CatalogoCuentas;

use Modules\Contabilidad\CatalogoCuentas\AccountLevel;
use Modules\Contabilidad\CatalogoCuentas\InvalidAccount;
use Modules\Contabilidad\CatalogoCuentas\NewAccountRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NewAccountRulesTest extends TestCase
{
    private const array CHART = ['1', '11', '1110', '111005', '2', '24', '2401', '240101', '4'];

    public function test_the_code_gives_the_nature_the_type_and_the_parent(): void
    {
        $this->assertSame(['nature' => 'DEBITO', 'type' => 'Mayor', 'parent' => ''], $this->classify('5'));
        $this->assertSame(['nature' => 'DEBITO', 'type' => 'Mayor', 'parent' => '1'], $this->classify('12'));
        $this->assertSame(['nature' => 'DEBITO', 'type' => 'Mayor', 'parent' => '11'], $this->classify('1105'));
        $this->assertSame(['nature' => 'DEBITO', 'type' => 'Auxiliar', 'parent' => '111005'], $this->classify('111005001'));
        $this->assertSame(['nature' => 'CREDITO', 'type' => 'Auxiliar', 'parent' => '240101'], $this->classify('240101001'));
        $this->assertSame(['nature' => 'CREDITO', 'type' => 'Mayor', 'parent' => '4'], $this->classify('41'));
        $this->assertSame(['nature' => 'CREDITO', 'type' => 'Mayor', 'parent' => ''], $this->classify('3'));
    }

    public function test_the_auxiliary_level_is_the_longest_one_even_when_it_is_not_level_5(): void
    {
        $levels = [new AccountLevel(1, 1, 1), new AccountLevel(2, 1, 2), new AccountLevel(3, 2, 4)];

        $this->assertSame('Auxiliar', NewAccountRules::classify('1105', $levels, fn (string $code): bool => $code === '11')['type']);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidCodes(): iterable
    {
        yield 'vacío' => ['', 'Digite el número de la cuenta contable'];
        yield 'con letras' => ['11a5', 'El número de la cuenta contable solo puede tener dígitos'];
        yield 'con espacios' => ['11 05', 'El número de la cuenta contable solo puede tener dígitos'];
        yield 'ya existe' => ['1110', 'Esta cuenta contable ya ha sido creada'];
        yield 'sin nivel' => ['111', 'La cantidad de digitos no concuerda para una cuenta contable'];
        yield 'nivel inactivo' => ['11100500101', 'La cantidad de digitos no concuerda para una cuenta contable'];
        yield 'sin mayor de 1 dígito' => ['51', 'No tiene una cuenta mayor creada'];
        yield 'sin mayor' => ['111006001', 'No tiene una cuenta mayor creada'];
    }

    #[DataProvider('invalidCodes')]
    public function test_a_code_that_cannot_be_a_new_account_is_refused(string $code, string $message): void
    {
        $this->expectException(InvalidAccount::class);
        $this->expectExceptionMessage($message);

        $this->classify($code);
    }

    /**
     * @return array{nature: string, type: string, parent: string}
     */
    private function classify(string $code): array
    {
        $levels = [
            new AccountLevel(1, 1, 1), new AccountLevel(2, 1, 2), new AccountLevel(3, 2, 4),
            new AccountLevel(4, 2, 6), new AccountLevel(5, 3, 9), new AccountLevel(6, 2, 11, isActive: false),
        ];

        return NewAccountRules::classify($code, $levels, fn (string $candidate): bool => in_array($candidate, self::CHART, true));
    }
}
