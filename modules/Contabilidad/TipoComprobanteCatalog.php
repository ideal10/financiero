<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * The voucher types (`tipo_comprobante`) as the Estado comprobantes reports
 * read them, through the query builder: the list for their filter, the type of each voucher row, and the
 * legacy page that reflects each type again.
 *
 * Each legacy screen looked the type up its own way, so each lookup is kept:
 * byNumericCode() is `codigo=$tipo` (the type as a number, any status) and
 * activeByCode() is `estado='S' AND codigo='$tipo'` (text, active types only).
 * Both take the first row, cache it and return the code and category the
 * voucher screen opens the voucher by. The legacy rows wrote these as
 * JavaScript numbers, so a code or category that is not a number opens
 * nothing, and neither does a type with no row: both come back blank.
 */
final class TipoComprobanteCatalog
{
    /**
     * The page that reflects each voucher type again (opened with
     * ?consecutivo={number}), from the switch the legacy report screens
     * share. Any other type had '#', which opened nothing.
     */
    public const array REFLECT_PAGES = [
        '5' => 'contabilidad/herramientas/reflejar/recibo-caja/ver',
        '17' => 'cont-pagonominaver-reflejar.php',
        '6' => 'cont-girarcheques-reflejar.php',
        '2' => 'cont-recaudos-reflejar.php',
        '11' => 'cont-egreso-reflejar.php',
        '31' => 'cont-exentos-reflejar.php',
        '26' => 'contabilidad/herramientas/liquidacion-ingresos-internos/ver',
        '4' => 'cont-liquidarnomina-regrabar.php',
        '20' => 'cont-sinsituacion-reflejar.php',
        '21' => 'cont-buscasinsituacionegreso.php',
        '3' => 'cont-industriaver-reflejar.php',
        '12' => 'contabilidad/herramientas/pago-recaudo-terceros/ver',
        '14' => 'cont-recaudotransferencia-reflejar.php',
        '28' => 'contabilidad/herramientas/liquidacion-transferencia/ver',
        '15' => 'cont-pagotercerosvigant-reflejar.php',
    ];

    /** @var array<string, array{name: string, code: string, category: string}> */
    private array $numericTypes = [];

    /** @var array<string, array{name: string, code: string, category: string}> */
    private array $activeTypes = [];

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The active voucher types for a report's filter, as the legacy select
     * listed them: by name, or by code for the screens that sorted so.
     *
     * @return list<array{code: string, name: string}>
     */
    public function activeTypes(bool $byCode = false): array
    {
        return $this->db->table('tipo_comprobante')
            ->select('codigo', 'nombre')
            ->where('estado', 'S')
            ->orderBy($byCode ? 'codigo' : 'nombre')
            ->get()
            ->map(fn (object $row): array => ['code' => (string) $row->codigo, 'name' => (string) $row->nombre])
            ->all();
    }

    /**
     * The first voucher type of any status whose code equals the type as a
     * number, as the legacy `codigo=$tipo` read it; with $orderedByCode, the
     * first by code, as the screens that added `ORDER BY codigo` read it.
     *
     * @return array{name: string, code: string, category: string}
     */
    public function byNumericCode(string $type, bool $orderedByCode = false): array
    {
        $key = ($orderedByCode ? ' ORDER BY codigo' : '').$type;

        return $this->numericTypes[$key] ??= self::opening($this->firstType(
            $this->db->table('tipo_comprobante')
                ->select('nombre', 'codigo', 'id_cat')
                ->whereRaw('codigo = ? + 0', [$type])
                ->when($orderedByCode, fn (Builder $query): Builder => $query->orderBy('codigo')),
        ));
    }

    /**
     * The first active voucher type whose code is the type as text, as the
     * legacy `estado='S' AND codigo='$tipo'` read it; an inactive type has no
     * name and does not open.
     *
     * @return array{name: string, code: string, category: string}
     */
    public function activeByCode(string $type): array
    {
        return $this->activeTypes[$type] ??= self::opening($this->firstType(
            $this->db->table('tipo_comprobante')
                ->select('nombre', 'codigo', 'id_cat')
                ->where('estado', 'S')
                ->where('codigo', $type),
        ));
    }

    /**
     * The first row of the query, as an array, or null with none.
     *
     * @return array<string, mixed>|null
     */
    private function firstType(Builder $query): ?array
    {
        $row = $query->get()->first();

        return $row === null ? null : (array) $row;
    }

    /**
     * @param  array<string, mixed>|null  $row
     * @return array{name: string, code: string, category: string}
     */
    private static function opening(?array $row): array
    {
        $code = (string) ($row['codigo'] ?? '');
        $category = (string) ($row['id_cat'] ?? '');
        $opens = preg_match('/^\d+$/', $code) === 1 && preg_match('/^\d+$/', $category) === 1;

        return [
            'name' => (string) ($row['nombre'] ?? ''),
            'code' => $opens ? (string) (int) $code : '',
            'category' => $opens ? (string) (int) $category : '',
        ];
    }
}
