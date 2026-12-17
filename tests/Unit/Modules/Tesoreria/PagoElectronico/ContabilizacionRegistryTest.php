<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\PagoElectronico;

use Modules\Tesoreria\PagoElectronico\ContabilizacionRegistry;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Which requests of AMS book an electronic payment, and what the registry
 * keeps of them.
 */
final class ContabilizacionRegistryTest extends TestCase
{
    use ElectronicPaymentTables;

    public function test_the_cycle_defaults_when_ams_sends_none(): void
    {
        $this->assertSame(0, ContabilizacionRegistry::cycle([], 0));
        $this->assertSame(3, ContabilizacionRegistry::cycle(['booking_cycle' => 3], 0));
        $this->assertSame(3, ContabilizacionRegistry::cycle(['booking_cycle' => '3']));
    }

    public function test_a_cycle_without_a_default_is_required(): void
    {
        $this->expectExceptionObject(new InvalidPayloadException('Missing field: booking_cycle'));

        ContabilizacionRegistry::cycle([]);
    }

    #[DataProvider('invalidCycles')]
    public function test_a_cycle_that_is_not_a_non_negative_integer_is_refused(mixed $cycle): void
    {
        $this->expectExceptionObject(new InvalidPayloadException('booking_cycle must be a non-negative integer'));

        ContabilizacionRegistry::cycle(['booking_cycle' => $cycle], 0);
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function invalidCycles(): array
    {
        return ['negative' => [-1], 'decimal' => [1.5], 'text' => ['one'], 'blank' => [''], 'boolean' => [true], 'list' => [[1]]];
    }

    public function test_a_registry_without_cycle_columns_gets_them_and_keeps_its_bookings(): void
    {
        $con = $this->throwawayDatabase();
        $this->createRegistriesWithoutCycles($con);
        $con->query("INSERT INTO ams_electronic_payment_vouchers VALUES ('P1', 7, '2026-01-10 08:00:00')");

        $this->assertSame(['ok' => true, 'already_processed' => true, 'id_recibos' => 7], $this->book($con, 0, 8));
        $this->assertSame([['P1', '7', '2026-01-10 08:00:00', '0', null]], $this->rows($con, 'SELECT * FROM ams_electronic_payment_vouchers'));
    }

    public function test_reading_the_bookings_of_an_installation_that_never_booked_creates_no_table(): void
    {
        $con = $this->throwawayDatabase();

        $this->assertSame([], ContabilizacionRegistry::industryAndCommerce($con)->bookingsOf('P1'));
        $this->assertSame([], $this->rows($con, 'SHOW TABLES'));
    }

    public function test_a_failed_write_records_nothing(): void
    {
        $con = $this->throwawayDatabase();

        try {
            ContabilizacionRegistry::propertyTax($con)->book('P1', [], 0, fn (): int => throw new RuntimeException('No accounts.'));
            $this->fail('The failure was swallowed.');
        } catch (RuntimeException $e) {
            $this->assertSame('No accounts.', $e->getMessage());
        }

        $this->assertSame(['ok' => true, 'already_processed' => false, 'id_recibos' => 8], $this->book($con, 0, 8));
    }

    public function test_a_failed_second_booking_leaves_the_first_one_reversed(): void
    {
        $con = $this->throwawayDatabase();
        $this->book($con, 0, 7);
        $con->query('UPDATE ams_electronic_payment_vouchers SET reversed_at = NOW()');

        try {
            ContabilizacionRegistry::propertyTax($con)->book('P1', [], 1, fn (): int => throw new RuntimeException('No accounts.'));
            $this->fail('The failure was swallowed.');
        } catch (RuntimeException) {
            $this->assertSame([['7', '0', '1']], $this->rows($con, 'SELECT id_recibos, booking_cycle, reversed_at IS NOT NULL FROM ams_electronic_payment_vouchers'));
        }
    }

    public function test_an_active_booking_takes_the_higher_cycle_that_finds_it(): void
    {
        $con = $this->throwawayDatabase();
        $this->book($con, 0, 7);

        $this->assertSame(['ok' => true, 'already_processed' => true, 'id_recibos' => 7], $this->book($con, 2, 8));
        $this->book($con, 1, 9);

        $this->assertSame([['7', '2']], $this->rows($con, 'SELECT id_recibos, booking_cycle FROM ams_electronic_payment_vouchers'));
    }

    /**
     * @return array<string, bool|int>
     */
    private function book(mysqli $con, int $cycle, int $receipt): array
    {
        return ContabilizacionRegistry::propertyTax($con)->book('P1', [], $cycle, fn (): int => $receipt);
    }
}
