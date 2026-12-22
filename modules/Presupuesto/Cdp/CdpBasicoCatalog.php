<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * The lookups of the CDP básico screen, ported from the actions of
 * vue/presupuesto_ccp/ccp-cdpbasico.php, ccp-inicialgastosfun.php
 * (secciones, vigenciasDelGasto), vue/ccp-bienestransportables.php and
 * vue/ccp-servicios.php. Catalogs with versions read their latest one.
 *
 * Kept quirks, each with a test:
 * - a project is found by its code in any fiscal year, while the picker
 *   lists only the fiscal year's projects;
 * - the sources of a line also list the sources of its additions and
 *   credits, matched with LIKE on account, project and indicator (the
 *   project of credits without the trailing '%'), duplicates included;
 * - the CPC tree reads children by `padre` in every version, while the
 *   CPC search and the code lookup read the latest one;
 * - codes up to 4 are goods (`ccpetbienestransportables`), the rest
 *   services (`ccpetservicios`); a goods search lists 7-digit codes, a
 *   services search 5 and 7.
 */
final readonly class CdpBasicoCatalog
{
    public const string GOODS = '2';

    public const string SERVICES = '3';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return list<array{id: string, name: string, accountPrefix: string}>
     */
    public function expenseTypes(): array
    {
        return $this->db->table('ccpettipo_gasto')->where('estado', 'S')->get()
            ->map(fn ($row): array => ['id' => (string) $row->id, 'name' => (string) $row->nombre, 'accountPrefix' => (string) $row->inicio_cuenta])
            ->values()->all();
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function budgetSections(): array
    {
        return $this->db->table('pptoseccion_presupuestal')
            ->select('id_seccion_presupuestal', 'nombre')
            ->where('estado', 'S')
            ->groupBy('id_seccion_presupuestal')
            ->get()
            ->map(fn ($row): array => ['code' => str_pad((string) $row->id_seccion_presupuestal, 2, '0', STR_PAD_LEFT), 'name' => (string) $row->nombre])
            ->values()->all();
    }

    /**
     * The expense validities: `id` is what a CDP line stores.
     *
     * @return list<array{id: string, code: string, name: string}>
     */
    public function expenseValidities(): array
    {
        return $this->latest('ccpet_vigenciadelgasto')->get()
            ->map(fn ($row): array => ['id' => (string) $row->id, 'code' => (string) $row->codigo, 'name' => (string) $row->nombre])
            ->values()->all();
    }

    /**
     * The CCPET accounts under a prefix, with the auxiliary code joined to
     * the code, as the legacy picker listed them.
     *
     * @return list<array{code: string, name: string, type: string}>
     */
    public function accounts(string $prefix, string $keyword = ''): array
    {
        $query = $this->accountQuery()->where('codigo', 'like', $prefix.'%');
        if ($keyword !== '') {
            $query->whereRaw("CONCAT_WS(' ', codigo, nombre) LIKE ?", ['%'.$keyword.'%']);
        }

        return $query->get()->map(fn ($row): array => $this->account($row))->values()->all();
    }

    /**
     * A CCPET account by its code as the picker shows it (with the
     * auxiliary code, when there is one).
     *
     * @return array{code: string, name: string, type: string}|null
     */
    public function findAccount(string $code): ?array
    {
        $row = $this->accountQuery()
            ->whereRaw("IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', codigo, CONCAT(codigo, '-', codigo_auxiliar)) = ?", [$code])
            ->first();

        return $row === null ? null : $this->account($row);
    }

    /**
     * The number the next CDP of the year would take (seleccionarConsecutivo),
     * shown on the screen; the recorder takes the real one when it saves.
     */
    public function nextNumber(string $fiscalYear): int
    {
        return 1 + (int) $this->db->table('ccpetcdp')->where('vigencia', $fiscalYear)->where('tipo_mov', '201')->max('consvigencia');
    }

    /**
     * The CPC classifier the account is programmed with ('2' goods,
     * '3' services), or '' when it takes none.
     */
    public function cpcClassifier(string $account): string
    {
        return (string) ($this->db->table('ccpetprogramarclasificadoresgastos')->where('cuenta', $account)->value('clasificadores') ?? '');
    }

    /**
     * The sources a line may draw on (cargarFuentes).
     *
     * @return list<array{code: string, name: string}>
     */
    public function sources(string $account, string $expenseType, string $project = '', string $program = ''): array
    {
        $version = $this->db->table('ccpet_fuentes_cuipo')->max('version');

        if ($expenseType !== SaldoRubroFilters::INVESTMENT) {
            $initial = $this->db->table('ccpet_fuentes_cuipo as ccp_f')
                ->join('ccpetinicialgastosfun as ccp_g_i', 'ccp_f.codigo_fuente', '=', 'ccp_g_i.fuente')
                ->where('ccp_f.version', $version)
                ->where('ccp_g_i.cuenta', $account)
                ->where('ccp_g_i.valor', '>', 0);
        } else {
            $initial = $this->db->table('ccpet_fuentes_cuipo as ccp_f')
                ->join('ccpproyectospresupuesto_presupuesto as cpp_g_i_d', 'ccp_f.codigo_fuente', '=', 'cpp_g_i_d.id_fuente')
                ->join('ccpproyectospresupuesto as ccp_g_i', 'ccp_g_i.id', '=', 'cpp_g_i_d.codproyecto')
                ->where('ccp_f.version', $version)
                ->where('ccp_g_i.codigo', $project)
                ->where(fn (Builder $q) => $q->where('cpp_g_i_d.valorcsf', '>', 0)->orWhere('cpp_g_i_d.valorssf', '>', 0))
                ->where('cpp_g_i_d.indicador_producto', $program);
        }

        $additions = $this->db->table('ccpet_fuentes_cuipo as ccp_f')
            ->join('ccpet_adiciones as ccp_ad', 'ccp_f.codigo_fuente', '=', 'ccp_ad.fuente')
            ->where('ccp_f.version', $version)
            ->where('ccp_ad.cuenta', 'like', '%'.$account.'%')
            ->where('ccp_ad.bpim', 'like', '%'.$project.'%')
            ->where('ccp_ad.programatico', 'like', '%'.$program.'%');

        $credits = $this->db->table('ccpet_fuentes_cuipo as ccp_f')
            ->join('ccpet_traslados as ccp_cred', 'ccp_f.codigo_fuente', '=', 'ccp_cred.fuente')
            ->where('ccp_f.version', $version)
            ->where('ccp_cred.tipo', 'C')
            ->where('ccp_cred.cuenta', 'like', '%'.$account.'%')
            ->where('ccp_cred.bpim', 'like', '%'.$project)
            ->where('ccp_cred.programatico', 'like', '%'.$program.'%');

        $rows = [];
        foreach ([$initial, $additions, $credits] as $query) {
            foreach ($query->select('ccp_f.codigo_fuente', 'ccp_f.nombre')->groupBy('ccp_f.codigo_fuente')->get() as $row) {
                $rows[] = ['code' => (string) $row->codigo_fuente, 'name' => (string) $row->nombre];
            }
        }

        return $rows;
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function searchSources(string $keyword): array
    {
        return $this->codeNames($this->latest('ccpet_fuentes_cuipo'), 'codigo_fuente', 'nombre', $keyword);
    }

    public function sourceName(string $code): ?string
    {
        return $this->name($this->latest('ccpet_fuentes_cuipo')->where('codigo_fuente', $code), 'nombre');
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function projects(string $fiscalYear, string $keyword = ''): array
    {
        return $this->codeNames($this->db->table('ccpproyectospresupuesto')->where('vigencia', $fiscalYear), 'codigo', 'nombre', $keyword);
    }

    public function projectName(string $code): ?string
    {
        return $this->name($this->db->table('ccpproyectospresupuesto')->where('codigo', $code), 'nombre');
    }

    /**
     * The programmatic indicators of a project's products (cargarProgramaticos),
     * each with the indicator's name.
     *
     * @return list<array{code: string, name: string}>
     */
    public function programs(string $project): array
    {
        $rows = [];
        foreach ($this->db->table('ccpproyectospresupuesto')->where('codigo', $project)->pluck('id') as $projectId) {
            $indicators = $this->db->table('ccpproyectospresupuesto_productos')->where('codproyecto', $projectId)->groupBy('indicador')->pluck('indicador');
            foreach ($indicators as $indicator) {
                $rows[] = ['code' => (string) $indicator, 'name' => (string) $this->programName((string) $indicator)];
            }
        }

        return $rows;
    }

    public function programName(string $code): ?string
    {
        return $this->name($this->db->table('ccpetproductos')->where('codigo_indicador', $code), 'indicador_producto');
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function divipolas(string $keyword = ''): array
    {
        return $this->codeNames($this->latest('ccpet_divipolas'), 'codigo', 'nombre', $keyword);
    }

    public function divipolaName(string $code): ?string
    {
        return $this->name($this->latest('ccpet_divipolas')->where('codigo', $code), 'nombre');
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function chips(string $keyword = ''): array
    {
        return $this->codeNames($this->latest('ccpet_chip'), 'codigo', 'nombre', $keyword);
    }

    public function chipName(string $code): ?string
    {
        return $this->name($this->latest('ccpet_chip')->where('codigo', $code), 'nombre');
    }

    /**
     * A CPC code's title (buscarCpc): goods up to 4, services from 5.
     */
    public function cpcName(string $code): ?string
    {
        $table = (int) substr($code, 0, 1) <= 4 ? 'ccpetbienestransportables' : 'ccpetservicios';

        return $this->name($this->latest($table)->where('grupo', $code), 'titulo');
    }

    /**
     * The children of a CPC node (the tree of the CPC picker).
     *
     * @param  string  $classifier  self::GOODS or self::SERVICES
     * @return list<array{code: string, name: string}>
     */
    public function cpcChildren(string $classifier, string $parent): array
    {
        return $this->db->table($this->cpcTable($classifier))->select('grupo', 'titulo')->where('padre', $parent)->get()
            ->map(fn ($row): array => ['code' => (string) $row->grupo, 'name' => (string) $row->titulo])
            ->values()->all();
    }

    /**
     * The CPC codes under a section (the account's last digit) matching a
     * keyword (searchGeneral).
     *
     * @param  string  $classifier  self::GOODS or self::SERVICES
     * @return list<array{code: string, name: string}>
     */
    public function searchCpc(string $classifier, string $section, string $keyword): array
    {
        $query = $this->latest($this->cpcTable($classifier))
            ->select('grupo', 'titulo')
            ->whereRaw("CONCAT_WS(' ', grupo, titulo) LIKE ?", ['%'.$keyword.'%'])
            ->where('grupo', 'like', $section.'%');
        if ($classifier === self::GOODS) {
            $query->whereRaw('LENGTH(grupo) = 7');
        } else {
            $query->whereRaw('(LENGTH(grupo) = 7 OR LENGTH(grupo) = 5)');
        }

        $rows = $query->get()->map(fn ($row): array => ['code' => (string) $row->grupo, 'name' => (string) $row->titulo])->values()->all();
        $deeper = $this->cpcWithDeeperLevel($classifier, array_column($rows, 'code'));

        return array_values(array_filter($rows, fn (array $row): bool => ! in_array($row['code'], $deeper, true)));
    }

    /**
     * Los códigos de 5 dígitos que tienen códigos de 7 que empiezan por
     * ellos: el CPC va siempre en el último nivel, así que no se escogen.
     * En servicios los de 7 cuelgan del código de 4 (padre), no del de 5,
     * por eso se busca por el comienzo y no por el padre. Como el árbol, no
     * mira la versión.
     *
     * @param  list<string>  $codes
     * @return list<string>
     */
    public function cpcWithDeeperLevel(string $classifier, array $codes): array
    {
        $fiveDigits = array_values(array_filter($codes, static fn (string $code): bool => strlen($code) === 5));
        if ($fiveDigits === []) {
            return [];
        }

        return $this->db->table($this->cpcTable($classifier))
            ->selectRaw('DISTINCT LEFT(grupo, 5) AS code')
            ->whereRaw('LENGTH(grupo) = 7')
            ->whereIn($this->db->raw('LEFT(grupo, 5)'), $fiveDigits)
            ->pluck('code')->map(fn ($code): string => (string) $code)->all();
    }

    /**
     * Si un CPC se puede poner en una línea: el largo que permite
     * isSelectableCpc() y que no tenga un nivel más abajo.
     */
    public function isSelectableCpcCode(string $classifier, string $code): bool
    {
        return self::isSelectableCpc($classifier, $code) && $this->cpcWithDeeperLevel($classifier, [$code]) === [];
    }

    /**
     * Whether a CPC code may be put on a line: goods at 7 digits, services
     * at 5 or 7, as the pickers let users choose them.
     */
    public static function isSelectableCpc(string $classifier, string $code): bool
    {
        $length = strlen($code);

        return $classifier === self::GOODS ? $length === 7 : in_array($length, [5, 7], true);
    }

    private function cpcTable(string $classifier): string
    {
        return $classifier === self::GOODS ? 'ccpetbienestransportables' : 'ccpetservicios';
    }

    private function accountQuery(): Builder
    {
        return $this->db->table('cuentasccpet')
            ->selectRaw("IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', codigo, CONCAT(codigo, '-', codigo_auxiliar)) AS code")
            ->selectRaw("IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', nombre, CONCAT(nombre, '-', nombre_auxiliar)) AS name")
            ->addSelect('tipo')
            ->where('version', $this->db->table('cuentasccpet')->max('version'))
            ->orderBy('id');
    }

    /**
     * @return array{code: string, name: string, type: string}
     */
    private function account(object $row): array
    {
        return ['code' => (string) $row->code, 'name' => (string) $row->name, 'type' => (string) $row->tipo];
    }

    private function latest(string $table): Builder
    {
        return $this->db->table($table)->where('version', $this->db->table($table)->max('version'));
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    private function codeNames(Builder $query, string $code, string $name, string $keyword): array
    {
        if ($keyword !== '') {
            $query->whereRaw("CONCAT_WS(' ', {$code}, {$name}) LIKE ?", ['%'.$keyword.'%']);
        }

        return $query->select($code, $name)->get()
            ->map(fn ($row): array => ['code' => (string) $row->{$code}, 'name' => (string) $row->{$name}])
            ->values()->all();
    }

    private function name(Builder $query, string $column): ?string
    {
        $value = $query->value($column);

        return $value === null ? null : (string) $value;
    }
}
