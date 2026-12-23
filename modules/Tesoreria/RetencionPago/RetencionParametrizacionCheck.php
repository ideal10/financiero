<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

use App\Query;
use Closure;
use Illuminate\Database\ConnectionInterface;
use mysqli;

/**
 * Lee los catálogos y revisa la parametrización de las retenciones
 * (RetencionParametrizacion), para Buscar, Ver, el guardado y los procesos que
 * las usan.
 */
final readonly class RetencionParametrizacionCheck
{
    private const int CHUNK = 500;

    /**
     * @param  Closure(string, list<string>): list<array<string, mixed>>  $select
     */
    public function __construct(private Closure $select)
    {
    }

    public static function forMysqli(mysqli $connection): self
    {
        return new self(static fn (string $sql, array $bindings): array => Query::select($connection, $sql, $bindings));
    }

    public static function forConnection(ConnectionInterface $db): self
    {
        return new self(static fn (string $sql, array $bindings): array => array_map(
            static fn (object $row): array => (array) $row,
            $db->select($sql, $bindings),
        ));
    }

    /**
     * @param  list<RetencionDefinicion>  $withholdings
     * @return array<string, RetencionDiagnostico> por código
     */
    public function diagnose(array $withholdings, bool $checksBudget = true, bool $checksConcepts = true): array
    {
        $facts = $this->facts($withholdings, $checksBudget, $checksConcepts);
        $diagnoses = [];
        foreach ($withholdings as $withholding) {
            $diagnoses[$withholding->code] = RetencionParametrizacion::diagnose($withholding, $facts, $checksBudget, $checksConcepts);
        }

        return $diagnoses;
    }

    /**
     * No deja seguir con una retención que no se puede usar completa.
     *
     * @param  list<RetencionDefinicion>  $withholdings
     *
     * @throws InvalidRetencionPago con lo que le falta a la primera
     */
    public function assertUsable(array $withholdings, bool $checksBudget = true, bool $checksConcepts = true): void
    {
        foreach ($this->diagnose($withholdings, $checksBudget, $checksConcepts) as $diagnosis) {
            if ($diagnosis->isBlocking()) {
                throw new InvalidRetencionPago($diagnosis->refusal());
            }
        }
    }

    /**
     * @param  list<RetencionDefinicion>  $withholdings
     */
    private function facts(array $withholdings, bool $checksBudget, bool $checksConcepts): RetencionFacts
    {
        $accounts = $sources = $concepts = [];
        foreach ($withholdings as $withholding) {
            foreach ($withholding->lines as $line) {
                array_push($concepts, $line->causationConcept, $line->incomeConcept, $line->sgrConcept);
                array_push($accounts, $line->account, explode('-', $line->account, 2)[0]);
                $sources[] = $line->source;
            }
        }

        return new RetencionFacts(
            $checksConcepts ? $this->keys($concepts, "SELECT DISTINCT CONCAT(tipo, '|', codigo) AS clave FROM conceptoscontables_det WHERE estado = 'S' AND modulo = '4' AND tipo IN ('RI', 'RE', 'SR') AND cuenta <> '' AND codigo IN (%s)") : [],
            $checksBudget ? $this->keys($accounts, 'SELECT codigo AS clave FROM cuentasingresosccpetseleccionadas WHERE codigo IN (%s)') : [],
            $checksBudget ? $this->keys($accounts, "SELECT cuenta AS clave FROM ccpetprogramarclasificadores WHERE clasificadores IN ('1', '2', '3') AND cuenta IN (%s)") : [],
            $checksBudget ? $this->keys($sources, 'SELECT codigo_fuente AS clave FROM ccpet_fuentes_cuipo WHERE codigo_fuente IN (%s)') : [],
        );
    }

    /**
     * @param  list<string>  $values
     * @param  string  $sql  con un %s para los marcadores y la columna `clave`
     * @return array<string, true>
     */
    private function keys(array $values, string $sql): array
    {
        $values = array_values(array_unique(array_filter($values, static fn (string $value): bool => $value !== '')));
        $keys = [];
        foreach ($values === [] ? [] : array_chunk($values, self::CHUNK) as $chunk) {
            foreach (($this->select)(sprintf($sql, implode(', ', array_fill(0, count($chunk), '?'))), $chunk) as $row) {
                $keys[RetencionFacts::key((string) $row['clave'])] = true;
            }
        }

        return $keys;
    }
}
