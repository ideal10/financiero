<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe;

use Illuminate\Database\Connection;
use mysqli;

/**
 * Un informe leído: sus tablas, listas para la pantalla, el PDF y el Excel.
 */
final readonly class ResultadoInforme
{
    /** Las filas que puede traer un informe: con más, el navegador y el Excel se quedan sin memoria. */
    public const int MAX_ROWS = 30000;

    /** Las de un PDF, unas 200 páginas. */
    public const int MAX_PDF_ROWS = 5000;

    /**
     * @param  non-empty-list<TablaInforme>  $tables
     */
    private function __construct(public array $tables)
    {
    }

    /**
     * @throws InvalidInforme
     */
    public static function read(Connection $db, mysqli $connection, InformeTesoreria $report, ConsultaInforme $request): self
    {
        $result = new self($report->reader(new FuentesInforme($db, $connection))->read($request));
        if ($result->tables[0]->count() > self::MAX_ROWS) {
            throw new InvalidInforme('El informe trae '.number_format($result->tables[0]->count()).' registros y el máximo es '.number_format(self::MAX_ROWS).'. Escoja fechas más cercanas o agregue otro filtro.');
        }

        return $result;
    }

    /** La de la pestaña pedida o, si no está, la principal. */
    public function table(string $key): TablaInforme
    {
        return array_find($this->tables, static fn (TablaInforme $table): bool => $table->key === $key) ?? $this->tables[0];
    }

    /**
     * @return array{tablas: list<array<string, mixed>>, registros: int}
     */
    public function toArray(): array
    {
        return [
            'tablas' => array_map(static fn (TablaInforme $table): array => $table->toArray(), $this->tables),
            'registros' => $this->tables[0]->count(),
        ];
    }
}
