<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

/**
 * Lee `auditoria.detalle`, el JSON que escribe App\Audit\AuditDetail: los
 * datos del documento y la tabla de sus líneas, con las celdas unidas por "|".
 * Un detalle vacío ("" o "[]") o dañado queda sin datos ni líneas.
 */
final readonly class DetalleAuditoria
{
    private const string SEPARATOR = '|';

    /**
     * @param  list<list<string>>  $header  pares nombre y valor
     * @param  list<string>  $columns
     * @param  list<list<string>>  $rows
     */
    private function __construct(
        public array $header,
        public array $columns,
        public array $rows,
    ) {
    }

    public static function fromJson(string $json): self
    {
        $detail = json_decode($json, true);
        $detail = is_array($detail) ? $detail : [];
        $lines = is_array($detail['detalle'] ?? null) ? $detail['detalle'] : [];

        return new self(
            array_map(self::cells(...), self::texts($detail['cabecera'] ?? null)),
            self::texts($lines['columnas'] ?? null),
            array_map(self::cells(...), self::texts($lines['contenido'] ?? null)),
        );
    }

    /**
     * @return array{cabecera: list<list<string>>, columnas: list<string>, contenido: list<list<string>>}
     */
    public function toArray(): array
    {
        return ['cabecera' => $this->header, 'columnas' => $this->columns, 'contenido' => $this->rows];
    }

    /**
     * @return list<string>
     */
    private static function texts(mixed $values): array
    {
        return array_map(strval(...), array_values(array_filter(is_array($values) ? $values : [], is_scalar(...))));
    }

    /**
     * @return list<string>
     */
    private static function cells(string $row): array
    {
        return explode(self::SEPARATOR, $row);
    }
}
