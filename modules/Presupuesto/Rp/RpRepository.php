<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * A budget registration (RP) movement as the RP screen
 * (ccp-rpVisualizar.php) showed it: its header with the names of its third
 * party, supervisor and bank account, the date and requester of its CDP,
 * and its lines with the names of their classifiers. The lookups keep the
 * legacy page's queries, quirks included:
 *
 * - names are read from any version of the catalogs (first row found);
 * - the expense validity's name is looked up by `codigo`, though the line
 *   stores the validity's id;
 * - a budget section matches its id as stored, and a source its code;
 * - a CPC code whose first digit is below 5 is a good, any other a service;
 * - only the lines with a value are shown, ordered by account;
 * - the CDP's date and requester are those of the CDP movement of the same
 *   type as the RP movement shown, so a reversal shows them only when its
 *   CDP has a reversal of that type too;
 * - the bank account is the first of the RP's `ccpetrp_banco` rows found in
 *   `teso_cuentas_terceros` by number alone, whoever owns it.
 */
final readonly class RpRepository
{
    /** What each status of an RP is called on the screen. */
    public const array STATUS = ['S' => 'ACTIVO', 'C' => 'COMPLETO', 'N' => 'ANULADO', 'R' => 'REVERSADO'];

    public function __construct(private Connection $db)
    {
    }

    /**
     * The movements an RP has (201, 401, 402), one per header row, in order.
     *
     * @return list<string>
     */
    public function movementTypes(string $fiscalYear, int $number): array
    {
        return $this->db->table('ccpetrp')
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
        return (int) $this->db->table('ccpetrp')
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', $movementType)
            ->orderByDesc('consvigencia')
            ->value('consvigencia');
    }

    /**
     * A movement of an RP, or null when the year has none of that type.
     *
     * @return array{
     *     number: int, fiscalYear: string, movementType: string, date: string, status: string,
     *     statusName: string, cdp: int, cdpDate: string, requestedBy: string, contract: string,
     *     thirdParty: string, thirdPartyName: string, supervisor: string, supervisorName: string,
     *     bankAccount: string, bankAccountName: string, purpose: string, user: string, total: float,
     *     lines: list<array{
     *         expenseType: string, budgetSection: string, budgetSectionName: string, paymentMethod: string,
     *         expenseValidity: string, expenseValidityName: string, project: string, projectName: string,
     *         program: string, programName: string, account: string, accountName: string, source: string,
     *         sourceName: string, cpc: string, cpcName: string, divipola: string, chip: string, value: float
     *     }>
     * }|null
     */
    public function find(string $fiscalYear, int $number, string $movementType): ?array
    {
        /* SELECT DISTINCT * ... in a loop: the last row found wins. */
        $header = $this->db->table('ccpetrp')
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
        $rows = $this->db->table('ccpetrp_detalle')
            ->where('consvigencia', $number)
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', $movementType)
            ->where('valor', '>', 0)
            ->orderBy('cuenta')
            ->get();
        foreach ($rows as $row) {
            $lines[] = $this->line($row);
            $total += (float) $row->valor;
        }

        $cdp = $this->db->table('ccpetcdp')
            ->select('fecha', 'solicita')
            ->where('vigencia', (string) $header->vigencia)
            ->where('consvigencia', (string) $header->idcdp)
            ->where('tipo_mov', $movementType)
            ->first();
        $bank = $this->bankAccount((string) $header->vigencia, $number);

        return [
            'number' => (int) $header->consvigencia,
            'fiscalYear' => (string) $header->vigencia,
            'movementType' => (string) $header->tipo_mov,
            'date' => (string) $header->fecha,
            'status' => (string) $header->estado,
            'statusName' => self::STATUS[(string) $header->estado] ?? '',
            'cdp' => (int) $header->idcdp,
            'cdpDate' => (string) ($cdp->fecha ?? ''),
            'requestedBy' => (string) ($cdp->solicita ?? ''),
            'contract' => (string) $header->contrato,
            'thirdParty' => (string) $header->tercero,
            'thirdPartyName' => $this->personName((string) $header->tercero),
            'supervisor' => (string) $header->supervisor,
            'supervisorName' => $this->personName((string) $header->supervisor),
            'bankAccount' => $bank['number'],
            'bankAccountName' => $bank['name'],
            'purpose' => (string) $header->detalle,
            'user' => (string) $header->user,
            'total' => $total,
            'lines' => $lines,
        ];
    }

    /**
     * The staff members a supervisor is picked from (ventana-funcionarios.php):
     * every third party with an active post, as often as it has one.
     *
     * @return list<array{document: string, name: string, post: string}>
     */
    public function supervisors(): array
    {
        return $this->db->table('terceros as t')
            ->join('planestructura_terceros as pt', 'pt.cedulanit', '=', 't.cedulanit')
            ->join('planaccargos as pl', 'pl.codcargo', '=', 'pt.codcargo')
            ->select('pt.cedulanit', 'pl.nombrecargo', 't.nombre1', 't.nombre2', 't.apellido1', 't.apellido2')
            ->where('pt.estado', 'S')
            ->get()
            ->map(fn (object $row): array => [
                'document' => (string) $row->cedulanit,
                'name' => self::staffName($row),
                'post' => (string) $row->nombrecargo,
            ])
            ->values()
            ->all();
    }

    /**
     * Whether the tenant prints RPs with the certificate of
     * Modules\Presupuesto\Rp\CertificadoRpPdf (`configbasica.version` 2,
     * rpPdf.php) rather than with the older ccp-rpPdf.php layout.
     */
    public function printsCertificate(): bool
    {
        return (string) $this->db->table('configbasica')->value('version') === '2';
    }

    /**
     * buscatercero(): the names and company name of a third party, joined by
     * spaces, empty when it does not exist.
     */
    public function personName(string $document): string
    {
        $row = $this->db->table('terceros')
            ->select('nombre1', 'nombre2', 'apellido1', 'apellido2', 'razonsocial')
            ->where('cedulanit', $document)
            ->first();

        return $row === null ? '' : implode(' ', array_filter([$row->nombre1, $row->nombre2, $row->apellido1, $row->apellido2, $row->razonsocial]));
    }

    /**
     * @return array{number: string, name: string}
     */
    private function bankAccount(string $fiscalYear, int $number): array
    {
        $row = $this->db->table('ccpetrp_banco as rp')
            ->join('teso_cuentas_terceros as c', 'rp.banco', '=', 'c.numero_cuenta')
            ->join('hum_bancosfun as b', 'b.codigo', '=', 'c.codigo_banco')
            ->select('rp.banco', 'c.tipo_cuenta', 'b.nombre')
            ->where('rp.vigencia', $fiscalYear)
            ->where('rp.consvigencia', (string) $number)
            ->orderBy('rp.id')
            ->orderBy('c.id')
            ->first();

        return $row === null
            ? ['number' => '', 'name' => '']
            : ['number' => (string) $row->banco, 'name' => "{$row->banco} - {$row->tipo_cuenta} - {$row->nombre}"];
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
        $cpc = (string) $row->productoservicio;

        return [
            'expenseType' => (string) $row->tipo_gasto,
            'budgetSection' => (string) $row->seccion_presupuestal,
            'budgetSectionName' => $this->name($this->db->table('pptoseccion_presupuestal')->where('id_seccion_presupuestal', (string) $row->seccion_presupuestal), 'nombre'),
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
            'sourceName' => $this->name($this->db->table('ccpet_fuentes_cuipo')->where('codigo_fuente', (string) $row->fuente), 'nombre'),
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
     * ventana-funcionarios.php: the names only when the first one is there.
     */
    private static function staffName(object $row): string
    {
        if ((string) $row->nombre1 === '') {
            return '';
        }

        return implode(' ', array_filter([(string) $row->nombre1, (string) $row->nombre2, (string) $row->apellido1, (string) $row->apellido2], static fn (string $part): bool => $part !== ''));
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
