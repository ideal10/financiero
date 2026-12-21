<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Ingresos;

use Illuminate\Database\Connection;
use Modules\Tesoreria\RetencionPago\RetencionPagoCatalog;

/**
 * The lookups of Crear and Editar, read as teso-ingresosPredial.php,
 * teso-editaingresosPredial.php and their pickers did:
 *
 *   - concepts: `conceptoscontables` of module 4, type PR, by code;
 *   - the account picker (cuentasppto-ventana1.php) lists
 *     `cuentasingresosccpetseleccionadas` whose code or name contains the
 *     text, and only type C (detail) accounts can be chosen;
 *   - an account's name comes from `cuentasingresosccpet` of the latest
 *     version (buscaNombreCuentaCCPET($codigo, 1));
 *   - the classifier an account takes comes from
 *     `ccpetprogramarclasificadores` (1 CUIN, 2 goods, 3 services) and the
 *     sources are those of version 1 of `ccpet_fuentes_cuipo`: the same
 *     lookups as the withholding screens, which this class delegates to.
 */
final class IngresoPredialCatalog
{
    public const int SEARCH_LIMIT = 200;

    private readonly RetencionPagoCatalog $shared;

    public function __construct(private readonly Connection $db)
    {
        $this->shared = new RetencionPagoCatalog($db);
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function concepts(): array
    {
        return array_map(static fn (object $row): array => [
            'code' => (string) $row->codigo,
            'name' => (string) $row->nombre,
        ], $this->db->table('conceptoscontables')
            ->select('codigo', 'nombre')
            ->where('modulo', '4')
            ->where('tipo', 'PR')
            ->orderBy('codigo')
            ->get()->all());
    }

    public function conceptName(string $code): ?string
    {
        if ($code === '') {
            return null;
        }
        $name = $this->db->table('conceptoscontables')->where('modulo', '4')->where('tipo', 'PR')->where('codigo', $code)->value('nombre');

        return $name === null ? null : (string) $name;
    }

    /**
     * The selected income accounts whose code or name contains $search;
     * `selectable` is false for title accounts (type other than C).
     *
     * @return list<array{code: string, name: string, selectable: bool}>
     */
    public function incomeAccounts(string $search): array
    {
        $query = $this->db->table('cuentasingresosccpetseleccionadas')->select('codigo', 'nombre', 'tipo');
        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(static fn ($where) => $where->where('codigo', 'like', $like)->orWhere('nombre', 'like', $like));
        }

        return array_map(static fn (object $row): array => [
            'code' => (string) $row->codigo,
            'name' => (string) $row->nombre,
            'selectable' => (string) $row->tipo === 'C',
        ], $query->limit(self::SEARCH_LIMIT)->get()->all());
    }

    /**
     * The name of an income account in the latest version, or null when it
     * is not there.
     */
    public function accountName(string $code): ?string
    {
        if ($code === '') {
            return null;
        }
        $version = $this->db->table('cuentasingresosccpet')->max('version');
        $name = $this->db->table('cuentasingresosccpet')->where('codigo', $code)->where('version', $version)->value('nombre');

        return $name === null ? null : (string) $name;
    }

    public function classifierOf(string $account): ?string
    {
        return $this->shared->classifierOf($account);
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function classifierAccounts(string $classifier, string $search): array
    {
        return $this->shared->classifierAccounts($classifier, $search);
    }

    /**
     * @return array{code: string, name: string}|null
     */
    public function classifierAccount(?string $classifier, string $code): ?array
    {
        return $this->shared->classifierAccount($classifier, $code);
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function sources(string $search): array
    {
        return $this->shared->sources($search);
    }

    /**
     * @return array{code: string, name: string}|null
     */
    public function source(string $code): ?array
    {
        return $this->shared->source($code);
    }

    /**
     * Checks every line against the catalogs before anything is written.
     * The legacy screens checked nothing on the server; these are the
     * checks their pickers implied.
     *
     * @throws InvalidIngresoPredial naming the first line that fails
     */
    public function validate(IngresoPredialForm $form): void
    {
        foreach ($form->lines as $index => $line) {
            $number = $index + 1;
            if ($this->conceptName($line->concept) === null) {
                throw new InvalidIngresoPredial("Línea {$number}: el concepto {$line->concept} no es un concepto contable de predial (PR).");
            }
            if ($line->budgetAccount !== '' && $this->accountName($line->budgetAccount) === null) {
                throw new InvalidIngresoPredial("Línea {$number}: la cuenta presupuestal {$line->budgetAccount} no existe.");
            }
            $classifier = $this->classifierOf($line->budgetAccount);
            if ($line->classifierAccount !== '' && $this->classifierAccount($classifier, $line->classifierAccount) === null) {
                throw new InvalidIngresoPredial("Línea {$number}: la cuenta clasificadora {$line->classifierAccount} no corresponde al clasificador de la cuenta presupuestal.");
            }
            if ($line->source !== '' && $this->source($line->source) === null) {
                throw new InvalidIngresoPredial("Línea {$number}: la fuente {$line->source} no existe.");
            }
        }
    }
}
