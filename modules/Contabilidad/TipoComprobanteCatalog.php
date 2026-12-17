<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use App\Query;
use mysqli;

/**
 * The voucher types (`tipo_comprobante`) as the Estado comprobantes reports
 * read them: the list for their filter, the type of each voucher row, and the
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
        '5' => 'cont-recibocaja-reflejar.php',
        '17' => 'cont-pagonominaver-reflejar.php',
        '6' => 'cont-girarcheques-reflejar.php',
        '2' => 'cont-recaudos-reflejar.php',
        '11' => 'cont-egreso-reflejar.php',
        '31' => 'cont-exentos-reflejar.php',
        '26' => 'cont-sinrecaudos-reflejar.php',
        '4' => 'cont-liquidarnomina-regrabar.php',
        '20' => 'cont-sinsituacion-reflejar.php',
        '21' => 'cont-buscasinsituacionegreso.php',
        '3' => 'cont-industriaver-reflejar.php',
        '12' => 'cont-pagoterceros-reflejar.php',
        '14' => 'cont-recaudotransferencia-reflejar.php',
        '28' => 'cont-recaudotransferencialiquidar-reflejar.php',
        '15' => 'cont-pagotercerosvigant-reflejar.php',
    ];

    /** @var array<string, array{name: string, code: string, category: string}> */
    private array $numericTypes = [];

    /** @var array<string, array{name: string, code: string, category: string}> */
    private array $activeTypes = [];

    public function __construct(private readonly mysqli $entity)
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
        $order = $byCode ? 'codigo' : 'nombre';

        return array_map(
            fn (array $row): array => ['code' => (string) $row['codigo'], 'name' => (string) $row['nombre']],
            Query::select($this->entity, "SELECT codigo, nombre FROM tipo_comprobante WHERE estado = 'S' ORDER BY {$order}"),
        );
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
        $order = $orderedByCode ? ' ORDER BY codigo' : '';

        return $this->numericTypes[$order.$type] ??= self::opening(
            Query::select($this->entity, "SELECT nombre, codigo, id_cat FROM tipo_comprobante WHERE codigo = ? + 0{$order}", [$type])[0] ?? null,
        );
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
        return $this->activeTypes[$type] ??= self::opening(
            Query::select($this->entity, "SELECT nombre, codigo, id_cat FROM tipo_comprobante WHERE estado = 'S' AND codigo = ?", [$type])[0] ?? null,
        );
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
