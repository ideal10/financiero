<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PuenteAms;

use App\Http\AmsAnswer;
use App\Http\AmsContract;
use Modules\Contabilidad\Comprobante\MissingAccounts;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionLiquidacion;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\ParametrosContables;
use mysqli;
use mysqli_sql_exception;

/**
 * What api/health.php tells AMS about the bridge: the contract and the
 * messages this side speaks, and whether what it needs to book is set up.
 *
 * Missing accounts only warn: AMS pauses an entity when a message needs one,
 * so an entity that never uses a concept is not stopped.
 */
final class Salud
{
    /** The messages of the contract this side takes. */
    public const array CAPABILITIES = ['booking_cycles', 'invoice_state', 'dry_run', 'electronic_reversal', 'bridge_records', 'open_years', 'payroll_approvals', 'ica_tax_posting', 'terceros', 'quality', 'outbox'];

    private const array INCOME_CODES = ['01', '02', '03', '04'];

    private const array EMPTY_OUTBOX = ['pending' => 0, 'failed' => 0, 'oldest_at' => null];

    /** The receipt fee AMS may charge (administrative charge). */
    private const string CHARGE_CONCEPT = '35';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  mysqli|null  $connection  null when the database cannot be reached
     */
    public static function answer(?mysqli $connection): AmsAnswer
    {
        $salud = $connection === null ? null : new self($connection);
        $missing = $salud?->missingAccounts() ?? [];

        $data = [
            'status' => 'ok',
            'time' => date('c'),
            'contract' => AmsContract::VERSION,
            'capabilities' => self::CAPABILITIES,
            'database' => $salud !== null,
            'accounts' => ['missing' => $missing],
            'period' => ['open_today' => $salud?->isPeriodOpenToday() ?? false],
            'outbox' => $salud?->outbox() ?? self::EMPTY_OUTBOX,
        ];

        if ($salud === null) {
            return AmsAnswer::done('ready', 'La base de datos no está disponible.', $data);
        }

        return $missing === []
            ? AmsAnswer::done('ready', 'Listo.', $data)
            : AmsAnswer::done('ready', 'Faltan cuentas.', ['code' => AmsAnswer::ACCOUNTS_MISSING, ...$data]);
    }

    /**
     * What is not set up of the concepts and accounts the bookings need, as
     * staff name it.
     *
     * @return list<string>
     */
    public function missingAccounts(): array
    {
        $missing = [];
        $concepts = [self::CHARGE_CONCEPT => true];
        $codesWithoutCharge = [];

        foreach (self::INCOME_CODES as $code) {
            try {
                $found = array_map(strval(...), array_column(ContabilizacionReciboCaja::incomeConcepts($this->connection, $code), 'concept'));
            } catch (MissingAccounts|mysqli_sql_exception) {
                $missing[] = "código de ingreso predial {$code}";

                continue;
            }

            $amounts = array_intersect_key(ContabilizacionReciboCaja::AMOUNT_BY_CONCEPT, array_flip($found));
            $concepts += $amounts;
            if (! in_array('property', $amounts, true)) {
                $missing[] = "predial del código de ingreso predial {$code}";
            }
            if (! in_array(self::CHARGE_CONCEPT, $found, true)) {
                $codesWithoutCharge[] = $code;
            }
        }

        foreach (ContabilizacionLiquidacion::CONCEPTS as $writeOffs) {
            $concepts += array_flip($writeOffs);
        }

        ksort($concepts);
        foreach (array_keys($concepts) as $concept) {
            if (! $this->isSetUp(fn (): bool => ContabilizacionReciboCaja::conceptAccounts($this->connection, (string) $concept) !== [])) {
                $missing[] = "concepto {$concept}";
            }
        }

        // A booking reads its concepts from the income code, so the accounts alone do not book the charge.
        if (! in_array('concepto '.self::CHARGE_CONCEPT, $missing, true)) {
            foreach ($codesWithoutCharge as $code) {
                $missing[] = 'concepto '.self::CHARGE_CONCEPT." del código de ingreso predial {$code}";
            }
        }

        if (! $this->isSetUp(fn (): bool => ParametrosContables::load($this->connection)->bridgeAccount !== '')) {
            $missing[] = 'cuenta puente (tesoparametros)';
        }
        if (! $this->isSetUp(fn (): bool => ParametrosContables::load($this->connection)->cashAccount !== '')) {
            $missing[] = 'cuenta de caja (tesoparametros)';
        }
        if (! $this->isSetUp(fn (): bool => $this->roundingAccount() !== '')) {
            $missing[] = 'CUENTA_MILES';
        }

        return $missing;
    }

    /**
     * Periods are closed per user, so this is "open for someone".
     */
    public function isPeriodOpenToday(): bool
    {
        return $this->isSetUp(fn (): bool => (new PeriodoCerrado($this->connection))->isOpenForAnyone(date('Y-m-d')));
    }

    /**
     * What this side has still to tell AMS.
     *
     * @return array{pending: int, failed: int, oldest_at: string|null}
     */
    public function outbox(): array
    {
        try {
            return (new SalidasRepository($this->connection))->backlog();
        } catch (mysqli_sql_exception) {
            // Its table comes with the first migration or the first receipt.
            return self::EMPTY_OUTBOX;
        }
    }

    /**
     * @param  \Closure(): bool  $check  false too when its table is not there
     */
    private function isSetUp(\Closure $check): bool
    {
        try {
            return $check();
        } catch (mysqli_sql_exception) {
            return false;
        }
    }

    private function roundingAccount(): string
    {
        $row = $this->connection->query("SELECT valor_inicial FROM dominios WHERE nombre_dominio = 'CUENTA_MILES' LIMIT 1")->fetch_assoc();

        return (string) ($row['valor_inicial'] ?? '');
    }
}
