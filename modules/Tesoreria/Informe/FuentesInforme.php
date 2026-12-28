<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe;

use Illuminate\Database\Connection;
use Modules\Tesoreria\DeclaracionRetenciones\CuentaOrigen;
use Modules\Tesoreria\DeclaracionRetenciones\CuentasOrigen;
use Modules\Tesoreria\Tercero\TerceroRecord;
use mysqli;

/**
 * De donde leen todos los informes: la base, los nombres de los terceros y las
 * cuentas bancarias.
 */
final class FuentesInforme
{
    /** @var array<string, string> documento => nombre; con "_" para que PHP no lo vuelva número */
    private array $names = [];

    private readonly CuentasOrigen $accounts;

    /**
     * @param  mysqli  $connection  la misma base, para las clases que aún leen por mysqli
     */
    public function __construct(public readonly Connection $db, public readonly mysqli $connection)
    {
        $this->accounts = new CuentasOrigen($connection);
    }

    /**
     * @param  list<string|int|float>  $bindings
     * @return list<object>
     */
    public function select(string $sql, array $bindings = []): array
    {
        return $this->db->select($sql, $bindings);
    }

    /**
     * @param  string  ...$stored  lo que guardó el documento: el número de la cuenta o su cuenta contable. Vale la primera que no esté vacía
     */
    public function account(string $empty, string ...$stored): CuentaOrigen
    {
        return $this->accounts->find(array_find($stored, static fn (string $value): bool => trim($value) !== '') ?? '', $empty);
    }

    /**
     * Lee de una vez los nombres que se van a pedir con name(), también sin el
     * dígito de verificación: algunas liquidaciones guardaron el NIT con él y los
     * terceros están sin él.
     *
     * @param  list<string>  $documents
     */
    public function loadNames(array $documents): void
    {
        $documents = array_map(strval(...), [...$documents, ...array_map(self::withoutCheckDigit(...), $documents)]);
        $missing = array_filter(array_unique($documents), fn (string $document): bool => $document !== '' && ! isset($this->names["_{$document}"]));
        foreach (array_chunk($missing, 500) as $chunk) {
            foreach ($this->db->table('terceros as t')->whereIn('t.cedulanit', $chunk)->select('t.cedulanit')->selectRaw(TerceroRecord::nameSql('t').' AS nombre')->get() as $row) {
                $this->names["_{$row->cedulanit}"] = trim((string) $row->nombre);
            }
        }
    }

    public function name(string $document): string
    {
        return ($this->names["_{$document}"] ?? '') ?: ($this->names['_'.self::withoutCheckDigit($document)] ?? '');
    }

    private static function withoutCheckDigit(string $document): string
    {
        return explode('-', $document)[0];
    }

    /** Sin los saltos ni los espacios de más de lo que escribió el usuario. */
    public static function clean(?string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $text));
    }
}
