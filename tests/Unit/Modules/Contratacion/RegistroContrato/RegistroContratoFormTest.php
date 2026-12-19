<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\RegistroContrato;

use Modules\Contratacion\RegistroContrato\InvalidRegistroContrato;
use Modules\Contratacion\RegistroContrato\ItemContrato;
use Modules\Contratacion\RegistroContrato\RegistroContratoForm;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RegistroContratoFormTest extends TestCase
{
    public function test_it_reads_the_screen_fields(): void
    {
        $form = RegistroContratoForm::fromInput($this->input([
            'start_date' => '2026-03-15', 'months' => '3', 'days' => '10', 'is_reserve' => 'true', 'guarantees' => 'S', 'value' => '1500.5',
            'items' => json_encode([['description' => 'Resma', 'unit' => 'und', 'quantity' => '2', 'unit_value' => '10.25']]),
        ]));

        $this->assertSame(['2026', 371, '2026-06-24', true, 'S', 1500.5], [$form->fiscalYear(), $form->cdp, $form->endDate(), $form->isReserve, $form->guarantees, $form->value]);
        $this->assertEquals([new ItemContrato('Resma', 'UND', 2.0, 10.25)], $form->items);
        $this->assertSame(20.5, $form->itemsTotal());
    }

    public function test_warehouse_articles_keep_their_unit_and_need_their_code(): void
    {
        $form = RegistroContratoForm::fromInput($this->input([
            'goes_to_warehouse' => 'S',
            'items' => json_encode([['article_code' => '0100001', 'description' => 'Resma', 'unit' => 'und', 'quantity' => '1', 'unit_value' => '3']]),
        ]));

        $this->assertSame(['0100001', 'und'], [$form->items[0]->articleCode, $form->items[0]->unit]);

        $this->expectExceptionMessage('Todos los campos de los items son obligatorios.');
        RegistroContratoForm::fromInput($this->input(['goes_to_warehouse' => 'S', 'items' => json_encode([['description' => 'Resma', 'unit' => 'und', 'quantity' => '1', 'unit_value' => '3']])]));
    }

    public function test_a_line_saved_by_the_legacy_screen_keeps_the_cents_of_its_total(): void
    {
        $legacy = ItemContrato::fromInput(['description' => 'Honorarios', 'unit' => 'MES', 'quantity' => '11', 'unit_value' => '516140151', 'total' => '5677541663.97'], false);
        $made = ItemContrato::fromInput(['description' => 'Honorarios', 'unit' => 'MES', 'quantity' => '2', 'unit_value' => '10', 'total' => '999'], false);

        $this->assertSame([5677541663.97, 20.0], [$legacy->total(), $made->total()]);
    }

    public function test_the_payment_terms_are_kept_as_typed(): void
    {
        $this->assertSame('Mensual ', RegistroContratoForm::fromInput($this->input(['payment_terms' => 'Mensual ']))->paymentTerms);
    }

    public function test_an_item_needs_a_positive_total(): void
    {
        $this->expectExceptionMessage('El subtotal del item "Resma" debe ser mayor a 0.');

        ItemContrato::fromInput(['description' => 'Resma', 'unit' => 'und', 'quantity' => '0', 'unit_value' => '3'], false);
    }

    /**
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function refusals(): iterable
    {
        yield 'addition without principal' => [['is_addition' => '1'], 'Debe seleccionar el consecutivo principal.'];
        yield 'contract without number' => [['contract_number' => ''], 'El número de contrato no puede quedar vacío.'];
        yield 'contract without SECOP code' => [['secop_code' => ''], 'El código SECOP no puede quedar vacío.'];
        yield 'no government type' => [['government_type' => ''], 'Debe seleccionar el tipo de contrato de gobernación.'];
        yield 'no SECOP type' => [['secop_type' => '0'], 'Debe seleccionar el tipo de contratación SECOP.'];
        yield 'no date' => [['date' => '2026-02-30'], RegistroContratoForm::MISSING_DATA];
        yield 'no CDP' => [['cdp' => ''], RegistroContratoForm::MISSING_DATA];
        yield 'no purpose' => [['purpose' => ' '], RegistroContratoForm::MISSING_DATA];
        yield 'no third party' => [['third_party' => ''], RegistroContratoForm::MISSING_DATA];
        yield 'long purpose' => [['purpose' => str_repeat('a', 801)], 'El campo objeto no puede tener más de 800 caracteres.'];
        yield 'bad items' => [['items' => '{"a":1}'], 'Los items del contrato no son válidos.'];
    }

    /**
     * @param  array<string, string>  $values
     */
    #[DataProvider('refusals')]
    public function test_it_refuses_what_the_legacy_screen_refused(array $values, string $message): void
    {
        $this->expectException(InvalidRegistroContrato::class);
        $this->expectExceptionMessage($message);

        RegistroContratoForm::fromInput($this->input($values));
    }

    public function test_an_act_or_a_reserve_needs_no_contract_number_nor_secop_code(): void
    {
        $act = RegistroContratoForm::fromInput($this->input(['document_type' => '2', 'contract_number' => '', 'secop_code' => '']));
        $reserve = RegistroContratoForm::fromInput($this->input(['is_reserve' => '1', 'contract_number' => '', 'secop_code' => '']));

        $this->assertFalse($act->needsContractNumber());
        $this->assertFalse($reserve->needsContractNumber());
    }

    public function test_without_a_start_date_there_is_no_end_date(): void
    {
        $this->assertNull(RegistroContratoForm::fromInput($this->input(['months' => '3']))->endDate());
    }

    /**
     * @param  array<string, string>  $values
     * @return array<string, string>
     */
    private function input(array $values = []): array
    {
        return [
            'date' => '2026-03-10', 'cdp' => '371', 'purpose' => 'Compra de papel', 'third_party' => '900123', 'government_type' => '1',
            'secop_type' => '4', 'document_type' => '1', 'contract_type' => '4', 'contract_number' => 'CPS-1', 'secop_code' => 'CO1.1',
            ...$values,
        ];
    }
}
