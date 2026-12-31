<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\PuenteAms;

use Closure;
use PHPUnit\Framework\AssertionFailedError;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Throwable;

/**
 * Money rules checked on many generated documents. The seed is fixed, so a
 * run is repeatable, and each case has its own: a failure prints it, and
 * `GENERATED_CASES_SEED=<that number> GENERATED_CASES=1` runs that case alone.
 */
trait GeneratesCases
{
    private Randomizer $random;

    /**
     * @param  Closure(): array<string, mixed>  $generate
     * @param  Closure(array<string, mixed>): void  $check
     */
    private function eachCase(int $count, Closure $generate, Closure $check): void
    {
        $seed = (int) (getenv('GENERATED_CASES_SEED') ?: 20261231);
        $count = (int) (getenv('GENERATED_CASES') ?: $count);

        for ($case = $seed; $case < $seed + $count; $case++) {
            $this->random = new Randomizer(new Mt19937($case));
            $document = $generate();

            try {
                $check($document);
            } catch (Throwable $e) {
                throw new AssertionFailedError("Seed {$case}: {$e->getMessage()}\n".json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), 0, $e);
            }
        }
    }

    private function chance(int $percent): bool
    {
        return $this->random->getInt(1, 100) <= $percent;
    }

    /** Whole pesos, of any size: from a coin to a large property. */
    private function pesos(int $least = 0): int
    {
        return $this->random->getInt($least, 10 ** $this->random->getInt(1, 9));
    }

    /**
     * 1 to 15 consecutive years up to $latest, as AMS sends them: whole pesos,
     * with lines at zero, interest wholly discounted, and the prompt payment
     * discount only on the latest year.
     *
     * @return list<array{fiscal_year: int, details: list<array<string, string>>}>
     */
    private function assessments(int $latest): array
    {
        $assessments = [];
        for ($year = $latest - $this->random->getInt(0, 14); $year <= $latest; $year++) {
            $details = [];
            foreach (['property', 'environmental', 'fire_department', 'street_lighting'] as $type) {
                if ($type === 'property' || $this->chance(60)) {
                    $details[] = $this->detail($type, $year === $latest);
                }
            }
            $assessments[] = ['fiscal_year' => $year, 'details' => $details];
        }

        return $assessments;
    }

    /**
     * @return array<string, string>
     */
    private function detail(string $type, bool $isLatest): array
    {
        $net = $this->chance(12) ? 0 : $this->pesos();
        $interest = $type === 'street_lighting' || $isLatest || $this->chance(15) ? 0 : $this->pesos();
        $discount = match (true) {
            $this->chance(20) => $interest,
            $this->chance(40) => $this->random->getInt(0, $interest),
            default => 0,
        };
        $incentive = $type === 'property' && $isLatest && $this->chance(40) ? $this->pesos() : 0;

        return array_map(strval(...), [
            'type' => $type, 'gross_value' => $net + $incentive, 'net_value' => $net, 'incentive_discount' => $incentive,
            'interest' => $interest, 'interest_discount' => $discount, 'total' => $net + $interest - $discount,
        ]);
    }

    /**
     * @param  list<array{fiscal_year: int, details: list<array<string, string>>}>  $assessments
     */
    private function totalOf(array $assessments): int
    {
        return array_sum(array_map(static fn (array $assessment): int => array_sum(array_map(intval(...), array_column($assessment['details'], 'total'))), $assessments));
    }

    /**
     * The assessments with one part of one detail a peso off.
     *
     * @param  list<array{fiscal_year: int, details: list<array<string, string>>}>  $assessments
     * @return list<array{fiscal_year: int, details: list<array<string, string>>}>
     */
    private function aPesoOff(array $assessments): array
    {
        $year = $this->random->getInt(0, count($assessments) - 1);
        $line = $this->random->getInt(0, count($assessments[$year]['details']) - 1);
        $part = $this->random->pickArrayKeys(['net_value' => 1, 'interest' => 1, 'interest_discount' => 1, 'total' => 1], 1)[0];
        $assessments[$year]['details'][$line][$part] = (string) ((int) $assessments[$year]['details'][$line][$part] + 1);

        return $assessments;
    }

    /**
     * What each account ends with, debits less credits, without those at zero.
     *
     * @param  iterable<array{account: string, debit: int|string, credit: int|string}>  $lines
     * @return array<string, int>
     */
    private function balances(iterable $lines): array
    {
        $balances = [];
        foreach ($lines as $line) {
            $balances[$line['account']] = ($balances[$line['account']] ?? 0) + $line['debit'] - $line['credit'];
        }
        ksort($balances);

        return array_filter($balances);
    }
}
