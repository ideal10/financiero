<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\RetencionPago\RetencionPagoCatalog;

/**
 * The lookups of Crear and Editar, read as
 * tesoreria/otros_tributos/models/ingresosModel.php did:
 *
 *   - concepts: `conceptoscontables` of module 4, type C, by code;
 *   - budget sections: the active ones of `pptoseccion_presupuestal`;
 *   - the account picker lists `cuentasingresosccpetseleccionadas` whose
 *     code or name STARTS with the text; an account's name comes from that
 *     table too, and Buscar marks an account that is not there as "no
 *     habilitada";
 *   - the classifier an account takes comes from
 *     `ccpetprogramarclasificadores` (1 CUIN, 2 goods, 3 services) and the
 *     sources are those of version 1 of `ccpet_fuentes_cuipo`: the same
 *     lookups as the withholding screens, which this class delegates to.
 */
final class IngresoCatalog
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
        ], $this->conceptQuery()->select('codigo', 'nombre')->orderBy('codigo')->get()->all());
    }

    public function conceptName(string $code): ?string
    {
        if ($code === '') {
            return null;
        }
        $name = $this->conceptQuery()->where('codigo', $code)->value('nombre');

        return $name === null ? null : (string) $name;
    }

    /**
     * The names of the treasury C concepts, by code as the collation
     * compares them (see IngresoRepository::key()).
     *
     * @return array<string, string>
     */
    public function conceptNames(): array
    {
        $names = [];
        foreach ($this->conceptQuery()->select('codigo', 'nombre')->get()->all() as $row) {
            $names[IngresoRepository::key((string) $row->codigo)] ??= (string) $row->nombre;
        }

        return $names;
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function sections(): array
    {
        return $this->shared->sections();
    }

    /**
     * @return array{code: string, name: string}|null
     */
    public function section(string $code): ?array
    {
        return $this->shared->section($code);
    }

    /**
     * The selected income accounts whose code or name starts with $search;
     * `selectable` is false for title accounts (type other than C).
     *
     * @return list<array{code: string, name: string, selectable: bool}>
     */
    public function incomeAccounts(string $search): array
    {
        $query = $this->db->table('cuentasingresosccpetseleccionadas')->select('codigo', 'nombre', 'tipo')->distinct();
        if ($search !== '') {
            $like = addcslashes($search, '%_\\').'%';
            $query->where(static fn (Builder $where) => $where->where('nombre', 'like', $like)->orWhere('codigo', 'like', $like));
        }

        return array_map(static fn (object $row): array => [
            'code' => (string) $row->codigo,
            'name' => (string) $row->nombre,
            'selectable' => (string) $row->tipo === 'C',
        ], $query->orderBy('codigo')->limit(self::SEARCH_LIMIT)->get()->all());
    }

    /**
     * The selected income account with this code, or null when it is not selected.
     *
     * @return array{code: string, name: string, selectable: bool}|null
     */
    public function incomeAccount(string $code): ?array
    {
        if ($code === '') {
            return null;
        }
        $row = $this->db->table('cuentasingresosccpetseleccionadas')->select('codigo', 'nombre', 'tipo')->where('codigo', $code)->orderBy('id')->first();

        return $row === null ? null : ['code' => (string) $row->codigo, 'name' => (string) $row->nombre, 'selectable' => (string) $row->tipo === 'C'];
    }

    /**
     * Which of $codes are selected income accounts, by code as the collation
     * compares them.
     *
     * @param  list<string>  $codes
     * @return array<string, true>
     */
    public function enabledAccounts(array $codes): array
    {
        $codes = array_values(array_filter(array_unique($codes), static fn (string $code): bool => $code !== ''));
        if ($codes === []) {
            return [];
        }
        $enabled = [];
        foreach ($this->db->table('cuentasingresosccpetseleccionadas')->whereIn('codigo', $codes)->pluck('codigo')->all() as $code) {
            $enabled[IngresoRepository::key((string) $code)] = true;
        }

        return $enabled;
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
     * Checks every line and source against the catalogs before anything is
     * written. The legacy screen checked nothing on the server; these are
     * the checks its pickers implied.
     *
     * @throws InvalidIngreso naming the first value that fails
     */
    public function validate(IngresoForm $form): void
    {
        foreach ($form->lines as $index => $line) {
            $where = $form->type === IngresoForm::SIMPLE ? '' : 'Línea '.($index + 1).': ';
            if ($this->conceptName($line->concept) === null) {
                throw new InvalidIngreso("{$where}el concepto {$line->concept} no es un concepto contable de ingresos de tesorería.");
            }
            if ($line->section !== '' && $this->section($line->section) === null) {
                throw new InvalidIngreso("{$where}la sección presupuestal {$line->section} no existe o no está activa.");
            }
            if ($line->budgetAccount === '') {
                continue;
            }
            $account = $this->incomeAccount($line->budgetAccount);
            if ($account === null || ! $account['selectable']) {
                throw new InvalidIngreso("{$where}la cuenta presupuestal {$line->budgetAccount} no es una cuenta de ingresos seleccionada de detalle.");
            }
            $classifier = $this->classifierOf($line->budgetAccount);
            if ($classifier !== null && $line->classifierAccount === '') {
                throw new InvalidIngreso("{$where}seleccione la cuenta de ".RetencionPagoCatalog::CLASSIFIERS[$classifier].' de la cuenta presupuestal.');
            }
            if ($line->classifierAccount !== '' && $this->classifierAccount($classifier, $line->classifierAccount) === null) {
                throw new InvalidIngreso("{$where}la cuenta clasificadora {$line->classifierAccount} no corresponde al clasificador de la cuenta presupuestal.");
            }
            if ($line->source !== '' && $this->source($line->source) === null) {
                throw new InvalidIngreso("{$where}la fuente {$line->source} no existe.");
            }
        }
        foreach ($form->sources as $source) {
            if ($this->source($source) === null) {
                throw new InvalidIngreso("La fuente {$source} no existe.");
            }
        }
    }

    private function conceptQuery(): Builder
    {
        return $this->db->table('conceptoscontables')->where('modulo', '4')->where('tipo', 'C');
    }
}
