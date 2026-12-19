<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * A CDP movement as the CDP screen (ccp-cdpVisualizar.php) showed it: its
 * header, its lines with the names of their classifiers, and its future
 * years. The lookups keep the legacy page's queries, quirks included:
 *
 * - names are read from any version of the catalogs (first row found);
 * - the expense validity's name is looked up by `codigo`, though the line
 *   stores the validity's id;
 * - a budget section matches its id as stored or as a number;
 * - a source has a name only when its code is longer than 6 characters;
 * - a CPC code whose first digit is below 5 is a good, any other a service;
 * - the lines are ordered by account.
 */
final readonly class CdpRepository
{
    /** What each status of a CDP is called on the screen. */
    public const array STATUS = ['S' => 'ACTIVO', 'C' => 'COMPLETO', 'N' => 'ANULADO', 'R' => 'REVERSADO'];

    public function __construct(private Connection $db)
    {
    }

    /**
     * The movements a CDP has (201, 401, 402), one per header row, in order.
     *
     * @return list<string>
     */
    public function movementTypes(string $fiscalYear, int $number): array
    {
        return $this->db->table('ccpetcdp')
            ->where('consvigencia', $number)
            ->where('vigencia', $fiscalYear)
            ->orderBy('tipo_mov')
            ->pluck('tipo_mov')
            ->map(fn ($type): string => (string) $type)
            ->all();
    }

    /**
     * The highest number of the year's movements of a type, which the
     * screen's "next" arrow stops at.
     */
    public function lastNumber(string $fiscalYear, string $movementType): int
    {
        return (int) $this->db->table('ccpetcdp')
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', $movementType)
            ->orderByDesc('consvigencia')
            ->value('consvigencia');
    }

    /**
     * The CDP request the CDP was made from (`ccpet_solicitud_cdp`), null for
     * a CDP made in CDP básico.
     *
     * @return array{number: int, fiscalYear: string}|null
     */
    public function request(string $fiscalYear, int $number): ?array
    {
        $request = $this->db->table('ccpet_solicitud_cdp as cs')
            ->join('plan_solicitud_cdp as s', 's.id', '=', 'cs.id_solicitud_cdp')
            ->select('s.consecutivo', 's.vigencia')
            ->where('cs.vigencia', $fiscalYear)
            ->where('cs.consecutivo', $number)
            ->first();

        return $request === null ? null : ['number' => (int) $request->consecutivo, 'fiscalYear' => (string) $request->vigencia];
    }

    /**
     * A movement of a CDP, or null when the year has none of that type.
     *
     * @return array{
     *     number: int, fiscalYear: string, movementType: string, date: string, status: string,
     *     statusName: string, requestedBy: string, purpose: string, user: string, total: float,
     *     lines: list<array{
     *         expenseType: string, budgetSection: string, budgetSectionName: string, paymentMethod: string,
     *         expenseValidity: string, expenseValidityName: string, project: string, projectName: string,
     *         program: string, programName: string, account: string, accountName: string, source: string,
     *         sourceName: string, cpc: string, cpcName: string, divipola: string, chip: string, value: float
     *     }>,
     *     futureYears: array{agreementNumber: string, agreementPurpose: string, lines: list<VigenciaFutura>}|null
     * }|null
     */
    public function find(string $fiscalYear, int $number, string $movementType): ?array
    {
        /* SELECT DISTINCT * ... in a loop: the last row found wins. */
        $header = $this->db->table('ccpetcdp')
            ->where('vigencia', $fiscalYear)
            ->where('consvigencia', $number)
            ->where('tipo_mov', $movementType)
            ->get()
            ->last();
        if ($header === null) {
            return null;
        }

        $lines = [];
        $total = 0.0;
        $rows = $this->db->table('ccpetcdp_detalle')
            ->where('consvigencia', $number)
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', $movementType)
            ->orderBy('cuenta')
            ->get();
        foreach ($rows as $row) {
            $lines[] = $this->line($row);
            $total += (float) $row->valor;
        }

        return [
            'number' => (int) $header->consvigencia,
            'fiscalYear' => (string) $header->vigencia,
            'movementType' => (string) $header->tipo_mov,
            'date' => (string) $header->fecha,
            'status' => (string) $header->estado,
            'statusName' => self::STATUS[(string) $header->estado] ?? '',
            'requestedBy' => (string) $header->solicita,
            'purpose' => (string) $header->objeto,
            'user' => (string) $header->user,
            'total' => $total,
            'lines' => $lines,
            'futureYears' => $this->futureYears($fiscalYear, $number),
        ];
    }

    /**
     * Whether the tenant prints CDPs with the certificate of
     * Modules\Presupuesto\Cdp\CertificadoCdpPdf (`configbasica.version`
     * 2) rather than with the older ccp-cdpPdf.php layout.
     */
    public function printsCertificate(): bool
    {
        return (string) $this->db->table('configbasica')->value('version') === '2';
    }

    /**
     * The future years agreed for a CDP (whatever its movement), or null
     * when it has none.
     *
     * @return array{agreementNumber: string, agreementPurpose: string, lines: list<VigenciaFutura>}|null
     */
    public function futureYears(string $fiscalYear, int $number): ?array
    {
        $agreement = $this->db->table('ccpetcdp_vigencias_futuras')
            ->where('vigencia', $fiscalYear)
            ->where('consvigencia', $number)
            ->first();
        if ($agreement === null) {
            return null;
        }

        $lines = $this->db->table('ccpetcdp_vigencias_futuras_det')
            ->where('idccpetcdp_vigencia_futura', $agreement->id)
            ->orderBy('id')
            ->get()
            ->map(fn (object $row): VigenciaFutura => VigenciaFutura::fromRow((array) $row))
            ->all();

        return ['agreementNumber' => (string) $agreement->num_acuerdo, 'agreementPurpose' => (string) $agreement->objeto, 'lines' => $lines];
    }

    /**
     * @return array{
     *     expenseType: string, budgetSection: string, budgetSectionName: string, paymentMethod: string,
     *     expenseValidity: string, expenseValidityName: string, project: string, projectName: string,
     *     program: string, programName: string, account: string, accountName: string, source: string,
     *     sourceName: string, cpc: string, cpcName: string, divipola: string, chip: string, value: float
     * }
     */
    private function line(object $row): array
    {
        $section = (string) $row->seccion_presupuestal;
        $cpc = (string) $row->productoservicio;

        return [
            'id' => (int) $row->id_cdpdetalle,
            'expenseType' => (string) $row->tipo_gasto,
            'budgetSection' => $section,
            'budgetSectionName' => $this->name(
                $this->db->table('pptoseccion_presupuestal')->where(fn (Builder $query) => $query
                    ->where('id_seccion_presupuestal', (string) (int) $section)
                    ->orWhere('id_seccion_presupuestal', $section)),
                'nombre',
            ),
            'paymentMethod' => (string) $row->medio_pago,
            'expenseValidity' => (string) $row->codigo_vigenciag,
            'expenseValidityName' => $this->name($this->db->table('ccpet_vigenciadelgasto')->where('codigo', (string) $row->codigo_vigenciag), 'nombre'),
            'project' => (string) $row->bpim,
            'projectName' => $this->name(
                $this->db->table('ccpproyectospresupuesto')->where('codigo', (string) $row->bpim)->where('vigencia', (string) $row->vigencia),
                'nombre',
            ),
            'program' => (string) $row->indicador_producto,
            'programName' => $this->name($this->db->table('ccpetproductos')->where('codigo_indicador', (string) $row->indicador_producto), 'producto'),
            'account' => (string) $row->cuenta,
            'accountName' => $this->name($this->db->table('cuentasccpet')->where('codigo', (string) $row->cuenta), 'nombre'),
            'source' => (string) $row->fuente,
            'sourceName' => $this->name(
                $this->db->table('ccpet_fuentes_cuipo')->where('codigo_fuente', (string) $row->fuente)->whereRaw('LENGTH(codigo_fuente) > 6'),
                'nombre',
            ),
            'cpc' => $cpc,
            'cpcName' => $this->name(
                $this->db->table(self::isGood($cpc) ? 'ccpetbienestransportables' : 'ccpetservicios')->where('grupo', $cpc),
                'titulo',
            ),
            'divipola' => (string) $row->divipola,
            'chip' => (string) $row->chip,
            'value' => (float) $row->valor,
        ];
    }

    /**
     * substr($cpc, 0, 1) < 5 as PHP 8 compares it: an empty code (a string
     * that is not numeric) counts as a good too.
     */
    private static function isGood(string $cpc): bool
    {
        return substr($cpc, 0, 1) < 5;
    }

    private function name(Builder $query, string $column): string
    {
        return (string) ($query->value($column) ?? '');
    }
}
