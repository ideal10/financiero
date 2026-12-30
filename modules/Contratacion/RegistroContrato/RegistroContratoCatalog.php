<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

use Modules\Tesoreria\Tercero\TerceroRecord;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Almacen\Inventario\Corte;

/**
 * What the contract registration screens pick from: the contract type
 * lists, the areas, the CDPs not yet registered, the data of a CDP's
 * request, the registrations an addition may extend, the warehouse
 * articles, third parties with their bank accounts and a supervisor's post,
 * as presupuesto_ccpet/registroContrato/models/registro_models.php and
 * getPaginacionCdpContratos() (Librerias/core/Paginacion.php) read them.
 *
 * Kept quirks, each with a test:
 * - the CDP picker lists creation movements (201) dated in the range, of
 *   any state, that have no registration of their year other than annulled
 *   ones; its text matches part of the purpose or of a detail's BPIN;
 * - a CDP without a request, or a request without a procurement plan, has
 *   plan "0" and method "NO APLICA";
 * - the addition picker lists the year's registrations that are not
 *   annulled nor additions, newest number first; its text matches part of
 *   the number, contract, SECOP code, purpose, third party or supervisor,
 *   by document or name;
 * - a name is the company name, else the four names, with the spaces
 *   between them collapsed;
 * - an article's code is its group and code joined, its name in lower case
 *   with a capital first letter, its unit the principal one.
 *
 * Deliberate differences, each with a test: the CDP picker keeps two CDPs
 * of the same number in different years apart (it grouped them by number);
 * a third party is found by its exact document (the legacy name lookup took
 * the first document starting with it); the addition picker matches the
 * names joined by single spaces (empty names doubled them, so "LUIS GOMEZ"
 * found nobody); the article search keeps inactive
 * articles out when it matches by name (the legacy OR escaped the state
 * filter) and the UNSPSC filter matches the start of the code (it had to
 * be typed whole).
 */
final readonly class RegistroContratoCatalog
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return list<array{id: int, code: string, name: string}>
     */
    public function governmentTypes(): array
    {
        return $this->codeList('ccp_contratos_gobernacion');
    }

    /**
     * @return list<array{id: int, code: string, name: string}>
     */
    public function secopTypes(): array
    {
        return $this->codeList('ccp_contratos_secop');
    }

    /**
     * @return list<array{code: int, name: string}>
     */
    public function areas(): array
    {
        return $this->db->table('planacareas')->select('codarea', 'nombrearea')->where('estado', 'S')->orderBy('codarea')->get()
            ->map(static fn (object $row): array => ['code' => (int) $row->codarea, 'name' => (string) $row->nombrearea])
            ->all();
    }

    /**
     * The CDPs a new registration may take.
     *
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     * @param  int|null  $perPage  null lists every CDP
     * @return array{rows: list<array{fiscalYear: string, number: int, date: string, purpose: string, value: float, bpin: string, area: string, areaName: string}>, total: int}
     */
    public function cdps(string $dateFrom, string $dateTo, int $area = 0, int $number = 0, string $text = '', ?int $perPage = 25, int $page = 1): array
    {
        $query = $this->db->table('ccpetcdp as cdp')
            ->leftJoin('ccpetcdp_detalle as det', function ($join): void {
                $join->on('det.consvigencia', '=', 'cdp.consvigencia')->on('det.vigencia', '=', 'cdp.vigencia');
            })
            ->leftJoin('planacareas as plan', 'plan.codarea', '=', 'det.area')
            ->whereNotExists(fn (Builder $exists) => $exists->selectRaw('1')
                ->from('ccp_registro_contrato as re')
                ->whereColumn('re.cdp', 'cdp.consvigencia')
                ->whereColumn('re.vigencia', 'cdp.vigencia')
                ->where('re.estado', '!=', RegistroContratoRecorder::ANNULLED))
            ->whereBetween('cdp.fecha', [$dateFrom, $dateTo])
            ->where('cdp.tipo_mov', '201')
            ->where(fn (Builder $where) => $where->where('det.bpim', 'like', '%'.$text.'%')->orWhere('cdp.objeto', 'like', '%'.$text.'%'));
        if ($area !== 0) {
            $query->where('det.area', (string) $area);
        }
        if ($number !== 0) {
            $query->where('cdp.consvigencia', $number);
        }
        $query->groupBy('cdp.vigencia', 'cdp.consvigencia');

        $total = $this->db->query()->fromSub((clone $query)->select('cdp.vigencia', 'cdp.consvigencia'), 'c')->count();
        $query->select('cdp.vigencia', 'cdp.consvigencia')
            ->selectRaw('MIN(cdp.fecha) AS fecha, MIN(cdp.objeto) AS objeto, MIN(cdp.valor) AS valor, MIN(det.bpim) AS bpim, MIN(det.area) AS area, MIN(plan.nombrearea) AS nombre_area')
            ->orderByDesc('cdp.consvigencia')
            ->orderByDesc('cdp.vigencia');
        if ($perPage !== null) {
            $query->forPage($page, $perPage);
        }

        $rows = $query->get()->map(static fn (object $row): array => [
            'fiscalYear' => (string) $row->vigencia,
            'number' => (int) $row->consvigencia,
            'date' => (string) $row->fecha,
            'purpose' => (string) $row->objeto,
            'value' => (float) $row->valor,
            'bpin' => (string) ($row->bpim ?? ''),
            'area' => (string) ($row->area ?? ''),
            'areaName' => (string) ($row->nombre_area ?? ''),
        ])->all();

        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * What the CDP's request brings to the registration: its document
     * type, contract type and act, and its procurement plan with the
     * method and the estimated term in months.
     *
     * @return array{requestId: int, documentType: int, contractType: int, actNumber: string, actDate: string, procurementPlan: string, procurementMethod: string, months: string}
     */
    public function request(int $cdp, string $fiscalYear): array
    {
        $requestId = (int) ($this->db->table('ccpet_solicitud_cdp')->where('consecutivo', $cdp)->where('vigencia', $fiscalYear)->value('id_solicitud_cdp') ?? 0);
        $request = $requestId === 0 ? null : $this->db->table('plan_solicitud_cdp')->where('id', $requestId)->first();
        $plan = $request === null || (int) $request->id_paa === 0 ? null : $this->db->table('contraplancompras as paa')
            ->join('plan_modalidad_seleccion as modalidad', 'modalidad.codigo', '=', 'paa.modalidad')
            ->select('paa.codplan', 'modalidad.nombre', 'paa.duracionest')
            ->where('paa.id', $request->id_paa)
            ->first();

        return [
            'requestId' => $request === null ? 0 : (int) $request->id,
            'documentType' => (int) ($request->tipo_contrato_o_acto ?? 0),
            'contractType' => (int) ($request->tipo_contrato ?? 0),
            'actNumber' => $request === null || (int) $request->numero_acto === 0 ? '' : (string) $request->numero_acto,
            'actDate' => $request === null || ! self::isDate((string) $request->fecha_acto) ? '' : (string) $request->fecha_acto,
            'procurementPlan' => $plan === null ? '0' : (string) $plan->codplan,
            'procurementMethod' => $plan === null ? 'NO APLICA' : (string) $plan->nombre,
            'months' => $plan === null ? '0' : (string) $plan->duracionest,
        ];
    }

    /**
     * The registrations of the year an addition may extend.
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function principals(string $fiscalYear, string $text = '', ?int $perPage = 25, int $page = 1): array
    {
        $query = $this->db->table('ccp_registro_contrato as cab')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'cab.tercero')
            ->leftJoin('terceros as s', function ($join): void {
                $join->on('s.cedulanit', '=', $this->db->raw('CAST(cab.supervisor AS CHAR)'))->where('cab.supervisor', '!=', 0);
            })
            ->where('cab.vigencia', $fiscalYear)
            ->where('cab.estado', '!=', RegistroContratoRecorder::ANNULLED)
            ->where(fn (Builder $where) => $where->where('cab.es_adicion', 0)->orWhereNull('cab.es_adicion'));
        if ($text !== '') {
            $like = '%'.$text.'%';
            $query->where(fn (Builder $where) => $where
                ->where('cab.codigo', 'like', $like)
                ->orWhere('cab.contrato', 'like', $like)
                ->orWhere('cab.secop_codigo', 'like', $like)
                ->orWhere('cab.objeto', 'like', $like)
                ->orWhere('cab.tercero', 'like', $like)
                ->orWhere('cab.supervisor', 'like', $like)
                ->orWhereRaw(self::searchableName('t').' LIKE ?', [$like])
                ->orWhereRaw(self::searchableName('s').' LIKE ?', [$like]));
        }

        $total = (clone $query)->count();
        $query->select(
            'cab.id',
            'cab.vigencia',
            'cab.codigo',
            'cab.fecha',
            'cab.objeto',
            'cab.tercero',
            'cab.supervisor',
            'cab.contrato',
            'cab.secop_codigo',
            'cab.tipo_contrato_gobernacion',
            'cab.tipo_documento',
            'cab.tipo_contrato',
            'cab.cuenta_banco',
            'cab.forma_pago',
            'cab.tipo_secop'
        )
            ->selectRaw(TerceroRecord::nameSql('t').' AS nombre_tercero, '.TerceroRecord::nameSql('s').' AS nombre_supervisor')
            ->orderByDesc('cab.codigo');
        if ($perPage !== null) {
            $query->forPage($page, $perPage);
        }

        $rows = $query->get()->map(static fn (object $row): array => [
            'id' => (int) $row->id,
            'fiscalYear' => (string) $row->vigencia,
            'number' => (int) $row->codigo,
            'date' => (string) $row->fecha,
            'purpose' => (string) $row->objeto,
            'contractNumber' => (string) $row->contrato,
            'secopCode' => (string) ($row->secop_codigo ?? ''),
            'thirdParty' => (string) $row->tercero,
            'thirdPartyName' => (string) ($row->nombre_tercero ?? ''),
            'supervisor' => (int) $row->supervisor === 0 ? '' : (string) $row->supervisor,
            'supervisorName' => (string) ($row->nombre_supervisor ?? ''),
            'governmentType' => (int) $row->tipo_contrato_gobernacion,
            'documentType' => (int) $row->tipo_documento,
            'contractType' => (int) $row->tipo_contrato,
            'bankAccount' => (string) $row->cuenta_banco,
            'paymentTerms' => (string) $row->forma_pago,
            'secopType' => (int) $row->tipo_secop,
        ])->all();

        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * Active warehouse articles whose code starts with, or whose name
     * contains, $text, and whose UNSPSC code starts with $unspsc.
     *
     * @return array{rows: list<array{code: string, name: string, unspsc: string, unit: string}>, total: int}
     */
    public function articles(string $text = '', string $unspsc = '', ?int $perPage = 25, int $page = 1): array
    {
        $query = $this->articleTable()->where('a.estado', 'S');
        if ($text !== '') {
            $query->where(fn (Builder $where) => $where->whereRaw('CONCAT(a.grupoinven, a.codigo) LIKE ?', [$text.'%'])->orWhere('a.nombre', 'like', '%'.$text.'%'));
        }
        if ($unspsc !== '') {
            $query->where('a.codunspsc', 'like', $unspsc.'%');
        }

        $total = (clone $query)->count();
        $query->select('a.nombre', 'a.codunspsc')
            ->selectRaw('CONCAT(a.grupoinven, a.codigo) AS code')
            ->selectSub($this->principalUnit(), 'unidad')
            ->orderBy('a.codigo')
            ->orderBy('a.grupoinven');
        if ($perPage !== null) {
            $query->forPage($page, $perPage);
        }

        $rows = $query->get()->map(static fn (object $row): array => [
            'code' => (string) $row->code,
            'name' => self::articleName((string) $row->nombre),
            'unspsc' => (string) $row->codunspsc,
            'unit' => (string) ($row->unidad ?? ''),
        ])->all();

        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * Every active article, by code, for the inventory template.
     *
     * @return list<array{code: string, name: string, unit: string}>
     */
    public function allArticles(): array
    {
        return $this->articleTable()
            ->select('a.nombre')
            ->selectRaw('CONCAT(a.grupoinven, a.codigo) AS code')
            ->selectSub($this->principalUnit(), 'unidad')
            ->where('a.estado', 'S')
            ->orderByRaw('CONCAT(a.grupoinven, a.codigo)')
            ->get()
            ->map(static fn (object $row): array => ['code' => (string) $row->code, 'name' => self::articleName((string) $row->nombre), 'unit' => (string) ($row->unidad ?? '')])
            ->all();
    }

    /**
     * An article by its code (group and code joined), null when there is none.
     *
     * @return array{code: string, name: string, unit: string}|null
     */
    public function article(string $code): ?array
    {
        $row = $this->articleTable()
            ->select('a.nombre')
            ->selectSub($this->principalUnit(), 'unidad')
            ->whereRaw('CONCAT(a.grupoinven, a.codigo) = ?', [$code])
            ->first();

        return $row === null ? null : ['code' => $code, 'name' => self::articleName((string) $row->nombre), 'unit' => (string) ($row->unidad ?? '')];
    }

    /**
     * The third party's id (`terceros.id_tercero`), null when no third party has that document.
     */
    public function thirdPartyId(string $document): ?int
    {
        $id = $document === '' ? null : $this->db->table('terceros')->where('cedulanit', $document)->value('id_tercero');

        return $id === null ? null : (int) $id;
    }

    /**
     * The third party's name, null when no third party has that document.
     */
    public function thirdPartyName(string $document): ?string
    {
        if ($document === '') {
            return null;
        }
        $name = $this->db->table('terceros as t')->where('t.cedulanit', $document)->selectRaw(TerceroRecord::nameSql('t').' AS nombre')->value('nombre');

        return $name === null ? null : (string) $name;
    }

    /**
     * The third party's bank accounts.
     *
     * @return list<array{type: string, bankName: string, number: string}>
     */
    public function bankAccounts(string $document): array
    {
        return $this->db->table('teso_cuentas_terceros as c')
            ->join('terceros as t', 't.id_tercero', '=', 'c.id_tercero')
            ->leftJoin('hum_bancosfun as b', 'b.codigo', '=', 'c.codigo_banco')
            ->select('c.tipo_cuenta', 'b.nombre', 'c.numero_cuenta')
            ->where('t.cedulanit', $document)
            ->orderBy('c.id')
            ->get()
            ->map(static fn (object $row): array => ['type' => (string) $row->tipo_cuenta, 'bankName' => (string) ($row->nombre ?? ''), 'number' => (string) $row->numero_cuenta])
            ->all();
    }

    /**
     * The post the supervisor holds in the entity's structure, '' when none.
     */
    public function supervisorPost(string $document): string
    {
        if ($document === '') {
            return '';
        }

        return (string) ($this->db->table('planaccargos as PC')
            ->join('planestructura_terceros as PT', 'PC.codcargo', '=', 'PT.codcargo')
            ->where('PT.cedulanit', $document)
            ->where('PT.estado', 'S')
            ->value('PC.nombrecargo') ?? '');
    }

    /**
     * The warehouse's articles as `a`: those of the perpetual inventory, with
     * the columns of the old table, once the entity has moved to it.
     */
    private function articleTable(): Builder
    {
        return $this->usesPerpetualInventory()
            ? $this->db->query()->fromSub(
                $this->db->table('inventario_articulos')->selectRaw("SUBSTRING(codigo, 5) AS codigo, LEFT(codigo, 4) AS grupoinven, nombre, unspsc AS codunspsc, IF(activo = 1, 'S', 'N') AS estado"),
                'a',
            )
            : $this->db->table('almarticulos as a');
    }

    private function usesPerpetualInventory(): bool
    {
        return (new Corte($this->db))->fecha() !== null;
    }

    /**
     * The article's principal unit (the first one when none is principal).
     */
    private function principalUnit(): Builder
    {
        if ($this->usesPerpetualInventory()) {
            return $this->db->table('inventario_articulos as d')->select('d.unidad')->whereRaw('d.codigo = CONCAT(a.grupoinven, a.codigo)')->limit(1);
        }

        return $this->db->table('almarticulos_det as d')
            ->select('d.unidad')
            ->whereRaw('d.articulo = CONCAT(a.grupoinven, a.codigo)')
            ->orderByDesc('d.principal')
            ->orderBy('d.id_det')
            ->limit(1);
    }

    /**
     * @return list<array{id: int, code: string, name: string}>
     */
    private function codeList(string $table): array
    {
        return $this->db->table($table)->select('id', 'codigo', 'nombre')->orderBy('id')->get()
            ->map(static fn (object $row): array => ['id' => (int) $row->id, 'code' => (string) $row->codigo, 'name' => (string) $row->nombre])
            ->all();
    }

    /**
     * The third party's names joined by single spaces, empty ones left out.
     */
    private static function searchableName(string $alias): string
    {
        return "CONCAT_WS(' ', NULLIF(TRIM({$alias}.nombre1), ''), NULLIF(TRIM({$alias}.nombre2), ''), NULLIF(TRIM({$alias}.apellido1), ''), NULLIF(TRIM({$alias}.apellido2), ''), NULLIF(TRIM({$alias}.razonsocial), ''))";
    }

    private static function articleName(string $name): string
    {
        return ucfirst(mb_strtolower($name, 'UTF-8'));
    }

    private static function isDate(string $value): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 && $value !== '0000-00-00';
    }
}
