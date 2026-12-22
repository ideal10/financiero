<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Dependencias\CatalogoDependencias;

/**
 * The lists the CDP request screen picks from, as
 * planeacion/solicitudCdp/models/cdp_model.php read them.
 *
 * Kept quirks, each with a test:
 * - the procurement plan lists the year's active entries, after a first
 *   "NO APLICA" row (id 0); its people in charge come from every year;
 * - an operating line's accounts are the CCPET accounts (with their
 *   auxiliary code) under the expense type that have an initial
 *   appropriation, an addition or a transfer in any year; an investment
 *   line's are every 2.3 account;
 * - an account's CPC list holds the 5 and 7 digit codes of its classifier
 *   (goods or services) whose first digit is the account's last one, unless
 *   that digit is 0.
 *
 * Deliberate difference: a source's name is that of the latest version
 * (`ccpet_fuentes_cuipo` has one version today), not of any version.
 */
final readonly class SolicitudCdpCatalog
{
    public const string OPERATING = '1';

    public const string INVESTMENT = '2';

    public const string MIXED = '3';

    public const string DEBT = '4';

    public const string OPERATION_EXPENSES = '5';

    /** The account each operating budget type lists its expense types under. */
    private const array EXPENSE_TYPE_PREFIXES = [self::OPERATING => '2.1', self::DEBT => '2.2', self::OPERATION_EXPENSES => '2.4'];

    public function __construct(private Connection $db)
    {
    }

    /**
     * Whether the budget type's lines are operating ones (with an expense type).
     */
    public static function hasExpenseType(string $budgetType): bool
    {
        return isset(self::EXPENSE_TYPE_PREFIXES[$budgetType]);
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function areas(): array
    {
        return $this->pairs($this->db->table('planacareas')->select('codarea as code', 'nombrearea as name')->where('estado', 'S')->orderBy('codarea'));
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function budgetSections(): array
    {
        return array_map(
            fn (array $dependencia): array => ['code' => $dependencia['codigo'], 'name' => $dependencia['nombre']],
            (new CatalogoDependencias($this->db))->activas(),
        );
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function expenseValidities(): array
    {
        return $this->pairs($this->db->table('ccpet_vigenciadelgasto')->select('codigo as code', 'nombre as name')->orderBy('id'));
    }

    public function sourceName(string $code): string
    {
        $version = $this->db->table('ccpet_fuentes_cuipo')->max('version');

        return (string) ($this->db->table('ccpet_fuentes_cuipo')->where('codigo_fuente', $code)->where('version', $version)->value('nombre') ?? '');
    }

    /**
     * @return list<array{code: string, name: string, group: string, sector: string}>
     */
    public function sectoralDetails(): array
    {
        return $this->db->table('ppto_codigos_sectoriales')->get()
            ->map(fn ($row): array => ['code' => (string) $row->codigo, 'name' => (string) $row->concepto, 'group' => (string) $row->grupo, 'sector' => (string) $row->sector])
            ->values()->all();
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function sectoralExpenses(): array
    {
        return $this->pairs($this->db->table('cuipo_sec_prog_gastos')->select('codigo as code', 'concepto as name')->orderBy('id'));
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function publicPolicies(): array
    {
        return $this->pairs($this->db->table('ccpet_politicapublica')->select('codigo as code', 'nombre as name')->orderBy('codigo'));
    }

    /**
     * The entity's order and type (`configbasica`), which decide whether an
     * investment line of sectors 19 and 22 needs its sectoral codes.
     *
     * @return array{order: string, entityType: string}
     */
    public function entity(): array
    {
        $row = $this->db->table('configbasica')->where('estado', 'S')->first();

        return ['order' => (string) ($row->orden ?? ''), 'entityType' => (string) ($row->tipo_entidad ?? '')];
    }

    /**
     * @return list<array{id: int, code: string, description: string, method: string, source: string, total: float, yearValue: float, inCharge: string}>
     */
    public function procurementPlan(string $fiscalYear): array
    {
        $entries = $this->db->table('contraplancompras as p')
            ->join('plan_modalidad_seleccion as m', 'p.modalidad', '=', 'm.codigo')
            ->join('plan_fuentes_paa as f', 'p.fuente', '=', 'f.codigo')
            ->select('p.id', 'p.codplan', 'p.descripcion', 'm.nombre as modalidad', 'f.nombre as fuente', 'p.valortotalest', 'p.valorestvigactual', 'p.contacto_respon')
            ->where('p.estado', 'S')
            ->where('p.vigencia', $fiscalYear)
            ->orderBy('p.id')
            ->get()
            ->map(fn ($row): array => [
                'id' => (int) $row->id, 'code' => (string) $row->codplan, 'description' => (string) $row->descripcion,
                'method' => (string) $row->modalidad, 'source' => (string) $row->fuente, 'total' => (float) $row->valortotalest,
                'yearValue' => (float) $row->valorestvigactual, 'inCharge' => (string) $row->contacto_respon,
            ])
            ->values()->all();

        return [self::notApplicable(), ...$entries];
    }

    /**
     * @return list<string>
     */
    public function procurementPeopleInCharge(): array
    {
        return $this->db->table('contraplancompras')->distinct()->pluck('contacto_respon')->map(fn ($name): string => (string) $name)->values()->all();
    }

    /**
     * The procurement plan entry a request points to, "NO APLICA" for 0.
     *
     * @return array{id: int, code: string, description: string, method: string}
     */
    public function procurementEntry(int $id): array
    {
        if ($id === 0) {
            return self::notApplicable();
        }
        $row = $this->db->table('contraplancompras as p')
            ->leftJoin('plan_modalidad_seleccion as m', 'p.modalidad', '=', 'm.codigo')
            ->select('p.codplan', 'p.descripcion', 'm.nombre as modalidad')
            ->where('p.id', $id)
            ->first();

        return ['id' => $id, 'code' => (string) ($row->codplan ?? ''), 'description' => (string) ($row->descripcion ?? ''), 'method' => (string) ($row->modalidad ?? '')];
    }

    /**
     * The expense types of an operating budget type: the level 3 accounts
     * under 2.1 (operating), 2.2 (debt) or 2.4 (operation expenses).
     *
     * @return list<array{code: string, name: string}>
     */
    public function expenseTypes(string $budgetType): array
    {
        $prefix = self::EXPENSE_TYPE_PREFIXES[$budgetType] ?? null;
        if ($prefix === null) {
            return [];
        }

        return $this->pairs($this->db->table('cuentasccpet')->select('codigo as code', 'nombre as name')
            ->where('codigo', 'like', $prefix.'%')->where('nivel', 3)->where('version', $this->accountVersion())->orderBy('codigo'));
    }

    /**
     * The accounts a line may take: an investment line's (budget type 2),
     * or an operating line's under its expense type (under 2.1 without one).
     *
     * @return list<array{code: string, name: string}>
     */
    public function accounts(string $lineType, string $expenseType): array
    {
        $version = $this->accountVersion();
        if ($lineType === self::INVESTMENT) {
            return $this->pairs($this->db->table('cuentasccpet')->select('codigo as code', 'nombre as name')
                ->where('codigo', 'like', '2.3%')->where('tipo', 'C')->where('version', $version)->orderBy('codigo'));
        }

        $code = "IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.codigo, CONCAT(t1.codigo, '-', t1.codigo_auxiliar))";
        $name = "IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.nombre, CONCAT(t1.nombre, '-', t1.nombre_auxiliar))";
        $budgeted = fn (string $table): string => "EXISTS (SELECT 1 FROM {$table} WHERE {$table}.cuenta = {$code})";

        return $this->pairs($this->db->table('cuentasccpet as t1')
            ->selectRaw("DISTINCT {$code} AS code, {$name} AS name")
            ->where('t1.version', $version)
            ->where('t1.codigo', 'like', ($expenseType !== '' ? $expenseType : '2.1').'%')
            ->where('t1.tipo', 'C')
            ->whereRaw('('.$budgeted('ccpetinicialgastosfun').' OR '.$budgeted('ccpet_adiciones').' OR '.$budgeted('ccpet_traslados').')')
            ->orderBy('code'));
    }

    public function accountName(string $code): string
    {
        return (string) ($this->db->table('cuentasccpet')
            ->whereRaw("IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', codigo, CONCAT(codigo, '-', codigo_auxiliar)) = ?", [$code])
            ->where('version', $this->accountVersion())
            ->value('nombre') ?? '');
    }

    /**
     * The CPC codes an account takes, empty when it takes none.
     *
     * Solo los del último nivel, como en el CDP básico: un código de 5
     * dígitos con códigos más largos que empiezan por él no se ofrece.
     *
     * @return list<array{code: string, name: string}>
     */
    public function cpc(string $account): array
    {
        $account = explode('-', $account)[0];
        $classifier = (string) ($this->db->table('ccpetprogramarclasificadoresgastos')->where('cuenta', $account)->value('clasificadores') ?? '');
        $table = match ($classifier) {
            '2' => 'ccpetbienestransportables',
            '3' => 'ccpetservicios',
            default => null,
        };
        if ($table === null) {
            return [];
        }

        $query = $this->db->table($table)->select('grupo as code', 'titulo as name')
            ->whereRaw('(LENGTH(grupo) = 5 OR LENGTH(grupo) >= 7)')
            ->orderBy('grupo');
        $lastDigit = substr($account, -1);
        if ($lastDigit !== '0') {
            $query->where('grupo', 'like', $lastDigit.'%');
        }

        return self::lastLevel($this->pairs($query));
    }

    /**
     * Los códigos que no son el comienzo de otro más largo de la lista.
     *
     * @param  list<array{code: string, name: string}>  $rows
     * @return list<array{code: string, name: string}>
     */
    private static function lastLevel(array $rows): array
    {
        $groups = [];
        foreach ($rows as $row) {
            for ($length = 5; $length < strlen($row['code']); $length++) {
                $groups[substr($row['code'], 0, $length)] = true;
            }
        }

        return array_values(array_filter($rows, static fn (array $row): bool => ! isset($groups[$row['code']])));
    }

    /**
     * Si la cuenta lleva CPC y el código no es del último nivel: tiene
     * códigos más largos que empiezan por él.
     */
    public function cpcHasDeeperLevel(string $account, string $cpc): bool
    {
        foreach ($cpc === '' ? [] : $this->cpc($account) as $row) {
            if ($row['code'] !== $cpc && str_starts_with($row['code'], $cpc)) {
                return true;
            }
        }

        return false;
    }

    public function cpcName(string $code): string
    {
        if ($code === '') {
            return '';
        }
        $table = (int) substr($code, 0, 1) <= 4 ? 'ccpetbienestransportables' : 'ccpetservicios';

        return (string) ($this->db->table($table)->where('grupo', $code)->value('titulo') ?? '');
    }

    /**
     * The latest request date among the pending requests (of any year): a
     * new request may not be dated before it.
     */
    public function latestPendingDate(): ?string
    {
        $date = $this->db->table('plan_solicitud_cdp')->where('estado', 'S')->max('fecha_solicitud');

        return $date === null ? null : (string) $date;
    }

    /**
     * @return array{id: int, code: string, description: string, method: string, source: string, total: float, yearValue: float, inCharge: string}
     */
    private static function notApplicable(): array
    {
        return ['id' => 0, 'code' => '0', 'description' => 'NO APLICA', 'method' => 'NO APLICA', 'source' => 'NO APLICA', 'total' => 0.0, 'yearValue' => 0.0, 'inCharge' => 'NO APLICA'];
    }

    private function accountVersion(): mixed
    {
        return $this->db->table('cuentasccpet')->max('version');
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    private function pairs(\Illuminate\Database\Query\Builder $query): array
    {
        return $query->get()->map(fn ($row): array => ['code' => (string) $row->code, 'name' => (string) $row->name])->values()->all();
    }
}
