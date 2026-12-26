<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

/**
 * An entry of the annual procurement plan (`contraplancompras`).
 */
final readonly class Paa
{
    /**
     * @param  int  $id  what the CDP requests keep; it is not the number
     * @param  string  $number  `codplan`, unique within its year
     * @param  string  $registeredOn  Y-m-d
     * @param  string  $startDate  Y-m-d
     * @param  list<string>  $codes  UNSPSC codes
     */
    public function __construct(
        public int $id,
        public string $number,
        public string $fiscalYear,
        public string $status,
        public string $registeredOn,
        public string $startDate,
        public int $months,
        public int $days,
        public string $description,
        public string $method,
        public string $methodName,
        public string $source,
        public string $sourceName,
        public float $total,
        public float $currentYear,
        public string $futureYears,
        public string $futureStatus,
        public string $responsible,
        public array $codes,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  the table's columns, with metodo and origen: the catalog names
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            number: (string) $row['codplan'],
            fiscalYear: (string) $row['vigencia'],
            status: (string) $row['estado'],
            registeredOn: (string) $row['fecharegistro'],
            startDate: (string) $row['fechaestinicio'],
            months: (int) $row['duracionest'],
            days: (int) $row['dias'],
            description: (string) $row['descripcion'],
            method: trim((string) $row['modalidad']),
            methodName: ModalidadSeleccion::label((string) ($row['metodo'] ?? $row['modalidad'])),
            source: trim((string) $row['fuente']),
            sourceName: trim((string) ($row['origen'] ?? $row['fuente'])),
            total: (float) $row['valortotalest'],
            currentYear: (float) $row['valorestvigactual'],
            futureYears: (string) $row['requierevigfut'],
            futureStatus: (string) $row['estadovigfut'],
            responsible: TextoPaa::line((string) $row['contacto_respon']),
            codes: TextoPaa::codes((string) $row['codigosunspsc']),
        );
    }

    /**
     * The entry as it would be with that data. The method and the source
     * have no name yet, only their code.
     */
    public function withData(DatosPaa $data): self
    {
        $line = $data->line;

        return new self(
            $this->id,
            $this->number,
            $this->fiscalYear,
            $this->status,
            $data->registeredOn,
            $data->startDate,
            $line->months,
            $line->days,
            $line->description,
            $line->method,
            $line->method,
            $line->source,
            $line->source,
            (float) $line->total,
            (float) $line->currentYear,
            $line->futureYears,
            $line->futureStatus,
            $line->responsible,
            $line->codes,
        );
    }

    public function isAnnulled(): bool
    {
        return $this->status === PaaStore::ANNULLED;
    }

    public function duration(): string
    {
        return ListadoPaa::duration($this->months, $this->days);
    }

    /**
     * Why it can be neither edited nor annulled, or ''.
     *
     * @param  array{certificates: list<mixed>, requests: list<mixed>}  $usage  see UsoPaa::of()
     * @param  list<string>  $openYears
     */
    public function lockReason(array $usage, array $openYears): string
    {
        $uses = UsoPaa::summary($usage);

        return match (true) {
            $this->isAnnulled() => "El PAA {$this->number} está anulado.",
            $uses !== '' => "El PAA {$this->number} está en uso: tiene {$uses}.",
            ! in_array($this->fiscalYear, $openYears, true) => "La vigencia {$this->fiscalYear} está bloqueada.",
            default => '',
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $responsible = DatosPaa::splitResponsible($this->responsible);

        return [
            'id' => $this->id,
            'number' => $this->number,
            'year' => $this->fiscalYear,
            'annulled' => $this->isAnnulled(),
            'registered_on' => $this->registeredOn,
            'start_date' => $this->startDate,
            'months' => $this->months,
            'days' => $this->days,
            'duration' => $this->duration(),
            'description' => $this->description,
            'method' => $this->method,
            'method_name' => $this->methodName,
            'source' => $this->source,
            'source_name' => $this->sourceName,
            'total' => $this->total,
            'current_year' => $this->currentYear,
            'future_years' => $this->futureYears,
            'future_status' => $this->futureStatus,
            'responsible_name' => $responsible['name'],
            'responsible_position' => $responsible['position'],
        ];
    }
}
