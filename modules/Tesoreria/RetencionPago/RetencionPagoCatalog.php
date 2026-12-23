<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\Dependencias\CatalogoDependencias;

/**
 * The lookups of the withholding screens, read as
 * tesoreria/retenciones_pagos/ModelRetenciones.php and the shared
 * getPaginacion*() helpers did.
 *
 * Kept on purpose, each with a test: the income accounts are the selected
 * ones of the latest version, searched by the start of their code or name,
 * and an auxiliary account shows as "code-auxiliary"; a stored account is
 * found by its plain code only; the sources are those of version 1; the
 * services classifier uses the latest version of the goods table.
 */
final class RetencionPagoCatalog
{
    /** The classifier types of ccpetprogramarclasificadores. */
    public const array CLASSIFIERS = ['1' => 'CUIN', '2' => 'Bienes transportables', '3' => 'Servicios'];

    /** `configbasica.tipo_entidad` de una entidad de regalías (Parametrización > MIPG > Entidad). */
    private const string REGALIAS = 'RG';

    /** How many results a search returns at most. */
    public const int SEARCH_LIMIT = 200;

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The accounting concepts of treasury of types RE (causation), RI
     * (income) and SR (SGR), by numeric code.
     *
     * @return list<array{code: string, name: string, type: string}>
     */
    public function concepts(): array
    {
        return array_map(fn (object $row): array => [
            'code' => (string) $row->codigo,
            'name' => (string) $row->nombre,
            'type' => (string) $row->tipo,
        ], $this->db->table('conceptoscontables')
            ->select('codigo', 'nombre', 'tipo')
            ->where('modulo', '4')
            ->whereIn('tipo', ['RE', 'SR', 'RI'])
            ->orderByRaw('CAST(codigo AS UNSIGNED)')
            ->get()->all());
    }

    /**
     * Si la entidad es de regalías: solo ellas usan el concepto SGR.
     */
    public function isEntidadRegalias(): bool
    {
        return (string) $this->db->table('configbasica')->value('tipo_entidad') === self::REGALIAS;
    }

    /**
     * The active budget sections.
     *
     * @return list<array{code: string, name: string}>
     */
    public function sections(): array
    {
        return array_map(
            fn (array $dependencia): array => ['code' => $dependencia['codigo'], 'name' => $dependencia['nombre']],
            (new CatalogoDependencias($this->db))->activasPorCreacion(),
        );
    }

    /**
     * @return array{code: string, name: string}|null
     */
    public function section(string $code): ?array
    {
        if ($code === '') {
            return null;
        }
        $name = $this->db->table('pptoseccion_presupuestal')->where('estado', 'S')->where('id_seccion_presupuestal', $code)->value('nombre');

        return $name === null ? null : ['code' => $code, 'name' => (string) $name];
    }

    /**
     * The selected income accounts whose code or name starts with $search.
     *
     * @return list<array{code: string, name: string, type: string}>
     */
    public function incomeAccounts(string $search): array
    {
        $query = $this->incomeAccountQuery();
        if ($search !== '') {
            $query->where(fn (Builder $where) => $where->where('t1.nombre', 'like', self::escape($search).'%')->orWhere('t1.codigo', 'like', self::escape($search).'%'));
        }

        return array_map(self::account(...), $query->limit(self::SEARCH_LIMIT)->get()->all());
    }

    /**
     * The account a code typed in the form names, as the search shows it
     * (an auxiliary account by "code-auxiliary").
     *
     * @return array{code: string, name: string, type: string}|null
     */
    public function incomeAccount(string $code): ?array
    {
        if ($code === '') {
            return null;
        }
        foreach ($this->incomeAccountQuery()->where('t1.codigo', explode('-', $code, 2)[0])->get()->all() as $row) {
            $account = self::account($row);
            if ($account['code'] === $code) {
                return $account;
            }
        }

        return null;
    }

    /**
     * A stored account as Editar found it: by the plain code (so an
     * auxiliary account stored as "code-auxiliary" is not found).
     *
     * @return array{code: string, name: string, type: string}|null
     */
    public function storedIncomeAccount(string $code): ?array
    {
        if ($code === '') {
            return null;
        }
        $row = $this->incomeAccountQuery()->where('t1.codigo', $code)->first();

        return $row === null ? null : self::account($row);
    }

    /**
     * The sources of version 1 whose code or name contains $search.
     *
     * @return list<array{code: string, name: string}>
     */
    public function sources(string $search): array
    {
        $query = $this->db->table('ccpet_fuentes_cuipo')->select('codigo_fuente', 'nombre')->where('version', '1');
        if ($search !== '') {
            $like = '%'.self::escape($search).'%';
            $query->where(fn (Builder $where) => $where->where('codigo_fuente', 'like', $like)->orWhere('nombre', 'like', $like));
        }

        return array_map(fn (object $row): array => [
            'code' => (string) $row->codigo_fuente,
            'name' => (string) $row->nombre,
        ], $query->orderBy('codigo_fuente')->limit(self::SEARCH_LIMIT)->get()->all());
    }

    /**
     * @return array{code: string, name: string}|null
     */
    public function source(string $code): ?array
    {
        if ($code === '') {
            return null;
        }
        $name = $this->db->table('ccpet_fuentes_cuipo')->where('version', '1')->where('codigo_fuente', $code)->value('nombre');

        return $name === null ? null : ['code' => $code, 'name' => (string) $name];
    }

    /**
     * The classifier an income account is programmed with ('1' CUIN, '2'
     * goods, '3' services), or null when it has none. An auxiliary account
     * without its own takes the one of its plain code.
     */
    public function classifierOf(string $account): ?string
    {
        if ($account === '') {
            return null;
        }
        foreach (array_unique([$account, explode('-', $account, 2)[0]]) as $code) {
            $classifier = (string) ($this->db->table('ccpetprogramarclasificadores')->where('cuenta', $code)->orderBy('id')->value('clasificadores') ?? '');
            if (array_key_exists($classifier, self::CLASSIFIERS)) {
                return $classifier;
            }
        }

        return null;
    }

    /**
     * The accounts of a classifier whose code or name contains $search.
     *
     * @return list<array{code: string, name: string}>
     */
    public function classifierAccounts(string $classifier, string $search = ''): array
    {
        $query = $this->classifierQuery($classifier);
        if ($query === null) {
            return [];
        }
        if ($search !== '') {
            $like = '%'.self::escape($search).'%';
            $query->where(fn (Builder $where) => $where->where('codigo', 'like', $like)->orWhere('nombre', 'like', $like));
        }

        return array_map(fn (object $row): array => [
            'code' => (string) $row->codigo,
            'name' => (string) $row->nombre,
        ], $query->limit(self::SEARCH_LIMIT)->get()->all());
    }

    /**
     * @return array{code: string, name: string}|null
     */
    public function classifierAccount(?string $classifier, string $code): ?array
    {
        $query = $classifier === null || $code === '' ? null : $this->classifierQuery($classifier);
        $row = $query?->where('codigo', $code)->first();

        return $row === null ? null : ['code' => (string) $row->codigo, 'name' => (string) $row->nombre];
    }

    private function incomeAccountQuery(): Builder
    {
        $version = $this->db->table('cuentasingresosccpet')->max('version');

        return $this->db->table('cuentasingresosccpet as t1')
            ->join('cuentasingresosccpetseleccionadas as t2', 't1.codigo', '=', 't2.codigo')
            ->selectRaw("IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.codigo, CONCAT(t1.codigo, '-', t1.codigo_auxiliar)) AS codigo")
            ->selectRaw("IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.nombre, CONCAT(t1.nombre, '-', t1.nombre_auxiliar)) AS nombre")
            ->addSelect('t1.tipo')
            ->where('t1.version', $version);
    }

    /**
     * The classifier's table as a (codigo, nombre) query: CUIN of its latest
     * version in id order; goods (7-digit groups) and services (5-digit
     * groups) of the goods table's latest version, by group.
     */
    private function classifierQuery(string $classifier): ?Builder
    {
        return match ($classifier) {
            '1' => $this->db->query()->fromSub(
                $this->db->table('ccpet_cuin')->select('id', 'codigo_cuin as codigo', 'nombre')
                    ->where('version', $this->db->table('ccpet_cuin')->max('version')),
                'clasificadora',
            )->orderBy('id'),
            '2', '3' => $this->db->query()->fromSub(
                $this->db->table($classifier === '2' ? 'ccpetbienestransportables' : 'ccpetservicios')
                    ->select('grupo as codigo', 'titulo as nombre')
                    ->where('version', $this->db->table('ccpetbienestransportables')->max('version'))
                    ->whereRaw('LENGTH(grupo) = ?', [$classifier === '2' ? 7 : 5]),
                'clasificadora',
            )->orderBy('codigo'),
            default => null,
        };
    }

    /**
     * @return array{code: string, name: string, type: string}
     */
    private static function account(object $row): array
    {
        return ['code' => (string) $row->codigo, 'name' => (string) $row->nombre, 'type' => (string) $row->tipo];
    }

    private static function escape(string $search): string
    {
        return addcslashes($search, '%_\\');
    }
}
