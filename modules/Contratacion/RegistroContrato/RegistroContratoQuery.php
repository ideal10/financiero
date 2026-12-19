<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

use Illuminate\Database\Connection;

/**
 * A saved contract registration as the edit screen shows it, and what its
 * printouts need besides (get_data_edit(), selectDetAdiciones() and the
 * minuta and start record controllers of presupuesto_ccpet/registroContrato).
 *
 * Kept quirks, each with a test:
 * - the document and contract types come from the CDP's request when the
 *   CDP has one, else from the registration; the act number and date only
 *   from the request;
 * - a plan code of 0, or none, reads "NO APLICA";
 * - the scope lines are those of the registration's number, whatever their
 *   year (the table has none): free items have no article code, articles do;
 * - a principal registration lists its additions that are not annulled, in
 *   the order they were linked;
 * - the budget text lists the CDP's lines once per account, source, BPIN
 *   and indicator: "indicator-BPIN-source, " for investment, else
 *   "account-source, ";
 * - the start record takes the CDP's first RP of the CDP's year that is
 *   neither annulled nor reversed.
 *
 * Deliberate differences, each with a test: the contractor's data is read
 * even when a piece is missing (the legacy INNER JOINs left everything
 * empty when the third party had no bank account, document type or
 * municipality) and the bank and account type are those of the
 * registration's account (the legacy ones were those of the third party's
 * first account).
 */
final readonly class RegistroContratoQuery
{
    public function __construct(private Connection $db, private RegistroContratoCatalog $catalog)
    {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $row = $this->db->table('ccp_registro_contrato as cab')
            ->leftJoin('ccp_registro_contrato_adiciones as ad', function ($join): void {
                $join->on('ad.registro_id', '=', 'cab.id')->where('ad.estado', '=', 'S');
            })
            ->leftJoin('ccp_registro_contrato as prin', 'prin.id', '=', 'ad.registro_id_principal')
            ->select('cab.*', 'ad.registro_id_principal', 'prin.codigo as codigo_principal')
            ->where('cab.id', $id)
            ->first();
        if ($row === null) {
            return null;
        }

        $fiscalYear = (string) $row->vigencia;
        $cdp = (int) $row->cdp;
        $request = $this->catalog->request($cdp, $fiscalYear);
        $hasRequest = $request['requestId'] !== 0;
        $supervisor = (int) $row->supervisor === 0 ? '' : (string) $row->supervisor;
        $assignee = (string) $row->cesion_contrato;
        $lines = $this->db->table('ccp_registro_contrato_det')->where('codigo', $row->codigo)->orderBy('id')->get();
        $line = static fn (object $item): array => [
            'description' => (string) $item->descripcion,
            'unit' => (string) $item->unidad,
            'quantity' => (float) $item->cantidad,
            'unit_value' => (float) $item->valor_unitario,
            'total' => (float) $item->valor_total,
            'article_code' => (int) $item->cod_articulo > 0 ? (string) $item->cod_articulo : null,
        ];

        return [
            'id' => (int) $row->id,
            'number' => (int) $row->codigo,
            'fiscalYear' => $fiscalYear,
            'status' => (string) $row->estado,
            'date' => (string) $row->fecha,
            'startDate' => self::date($row->fecha_inicio),
            'endDate' => self::date($row->fecha_terminacion),
            'cdp' => $cdp,
            'cdpDate' => (string) ($this->db->table('ccpetcdp')->where('consvigencia', $cdp)->where('vigencia', $fiscalYear)->where('tipo_mov', '201')->value('fecha') ?? ''),
            'isAddition' => (int) $row->es_adicion === 1,
            'isReserve' => (int) ($row->es_reserva ?? 0) === 1,
            'principalId' => (int) ($row->registro_id_principal ?? 0),
            'principalNumber' => $row->codigo_principal === null ? '' : (string) $row->codigo_principal,
            'governmentType' => (int) $row->tipo_contrato_gobernacion,
            'secopType' => (int) $row->tipo_secop,
            'documentType' => $hasRequest ? $request['documentType'] : (int) $row->tipo_documento,
            'contractType' => $hasRequest ? $request['contractType'] : (int) $row->tipo_contrato,
            'contractNumber' => (string) $row->contrato,
            'actNumber' => $request['actNumber'],
            'actDate' => $request['actDate'],
            'requestId' => $request['requestId'],
            'procurementPlan' => $request['procurementPlan'] === '0' ? 'NO APLICA' : $request['procurementPlan'],
            'procurementMethod' => $request['procurementPlan'] === '0' ? 'NO APLICA' : $request['procurementMethod'],
            'purpose' => (string) $row->objeto,
            'thirdParty' => (string) $row->tercero,
            'thirdPartyName' => $this->catalog->thirdPartyName((string) $row->tercero) ?? '',
            'bankAccount' => (string) $row->cuenta_banco,
            'supervisor' => $supervisor,
            'supervisorName' => $this->catalog->thirdPartyName($supervisor) ?? '',
            'supervisorPost' => $this->catalog->supervisorPost($supervisor),
            'assignee' => $assignee,
            'assigneeName' => $this->catalog->thirdPartyName($assignee) ?? '',
            'value' => (float) $row->valor,
            'months' => (string) $row->plazo,
            'days' => (int) $row->plazo_dias,
            'guarantees' => (string) $row->garantias,
            'paymentTerms' => (string) $row->forma_pago,
            'secopUrl' => (string) ($row->secop_url ?? ''),
            'secopCode' => (string) ($row->secop_codigo ?? ''),
            'goesToWarehouse' => $row->ingresa_almacen === 'S',
            'items' => $lines->filter(static fn (object $item): bool => (int) $item->cod_articulo <= 0)->map($line)->values()->all(),
            'articles' => $lines->filter(static fn (object $item): bool => (int) $item->cod_articulo > 0)->map($line)->values()->all(),
            'additions' => $this->additions((int) $row->id),
        ];
    }

    /**
     * The registrations before and after $id, by id, of every year, as the
     * legacy arrows moved.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $id): array
    {
        $previous = $this->db->table('ccp_registro_contrato')->where('id', '<', $id)->max('id');
        $next = $this->db->table('ccp_registro_contrato')->where('id', '>', $id)->min('id');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * What the start record and the minuta fill in besides the registration.
     *
     * @param  array<string, mixed>  $registration  as find() returns it
     * @return array{contractor: array{documentType: string, address: string, phone: string, email: string, issuedIn: string, accountType: string, accountNumber: string, bank: string}, budgetText: string, rp: array{number: string, date: string}|null}
     */
    public function printData(array $registration): array
    {
        return [
            'contractor' => $this->contractor((string) $registration['thirdParty'], (string) $registration['bankAccount']),
            'budgetText' => $this->budgetText((int) $registration['cdp'], (string) $registration['fiscalYear']),
            'rp' => $this->rp((int) $registration['cdp'], (string) $registration['cdpDate']),
        ];
    }

    /**
     * The PDF request of the saved registration (the legacy screen posted
     * the fields on screen).
     *
     * @param  array<string, mixed>  $registration  as find() returns it
     */
    public static function printRequest(array $registration): RegistroContratoPrintRequest
    {
        return new RegistroContratoPrintRequest(
            number: (string) $registration['number'],
            date: (string) $registration['date'],
            cdpNumber: (string) $registration['cdp'],
            amount: (float) $registration['value'],
            procurementPlan: (string) $registration['procurementPlan'],
            procurementMethod: (string) $registration['procurementMethod'],
            documentType: (int) $registration['documentType'],
            contractType: (int) $registration['contractType'],
            contractNumber: (string) $registration['contractNumber'],
            actNumber: (string) $registration['actNumber'],
            actDate: (string) $registration['actDate'],
            durationMonths: (string) $registration['months'],
            durationDays: (string) $registration['days'],
            hasGuarantees: $registration['guarantees'] === 'S',
            contractorDocument: (string) $registration['thirdParty'],
            contractorName: (string) $registration['thirdPartyName'],
            bankAccount: (string) $registration['bankAccount'],
            purpose: (string) $registration['purpose'],
            paymentTerms: (string) $registration['paymentTerms'],
            status: (string) $registration['status'],
        );
    }

    /**
     * @return list<array{id: int, number: int, cdp: int, purpose: string, value: float, linkedOn: string}>
     */
    private function additions(int $principalId): array
    {
        return $this->db->table('ccp_registro_contrato_adiciones as ad')
            ->join('ccp_registro_contrato as re', 're.id', '=', 'ad.registro_id')
            ->select('re.id', 're.codigo', 'ad.cdp', 're.objeto', 're.valor', 'ad.fecha_creacion')
            ->where('ad.registro_id_principal', $principalId)
            ->where('ad.estado', 'S')
            ->where('re.estado', '!=', RegistroContratoRecorder::ANNULLED)
            ->orderBy('ad.id')
            ->get()
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'number' => (int) $row->codigo,
                'cdp' => (int) $row->cdp,
                'purpose' => (string) $row->objeto,
                'value' => (float) $row->valor,
                'linkedOn' => date('d/m/Y', (int) strtotime((string) $row->fecha_creacion)),
            ])
            ->all();
    }

    /**
     * @return array{documentType: string, address: string, phone: string, email: string, issuedIn: string, accountType: string, accountNumber: string, bank: string}
     */
    private function contractor(string $document, string $bankAccount): array
    {
        $row = $this->db->table('terceros as t')
            ->leftJoin('docindentidad as di', 'di.id_tipodocid', '=', 't.tipodoc')
            ->leftJoin('danedpto as dp', 'dp.danedpto', '=', 't.depto')
            ->leftJoin('danemnpio as dm', function ($join): void {
                $join->on('dm.danemnpio', '=', 't.mnpio')->on('dm.danedpto', '=', 't.depto');
            })
            ->select('di.nombre as tipodoc', 't.direccion', 't.celular', 't.email', 'dp.nombredpto', 'dm.nom_mnpio')
            ->where('t.cedulanit', $document)
            ->first();
        $accounts = $this->catalog->bankAccounts($document);
        $account = current(array_filter($accounts, static fn (array $account): bool => $account['number'] === $bankAccount)) ?: ($accounts[0] ?? null);

        return [
            'documentType' => (string) ($row->tipodoc ?? ''),
            'address' => (string) ($row->direccion ?? ''),
            'phone' => (string) ($row->celular ?? ''),
            'email' => (string) ($row->email ?? ''),
            'issuedIn' => ($row->nom_mnpio ?? '').', '.($row->nombredpto ?? ''),
            'accountType' => (string) ($account['type'] ?? ''),
            'accountNumber' => $bankAccount !== '' ? $bankAccount : (string) ($account['number'] ?? ''),
            'bank' => (string) ($account['bankName'] ?? ''),
        ];
    }

    private function budgetText(int $cdp, string $fiscalYear): string
    {
        $rows = $this->db->table('ccpetcdp_detalle')
            ->select('cuenta', 'fuente', 'bpim', 'indicador_producto')
            ->where('consvigencia', $cdp)
            ->where('vigencia', $fiscalYear)
            ->groupBy('cuenta', 'fuente', 'bpim', 'indicador_producto')
            ->orderBy('cuenta')
            ->orderBy('fuente')
            ->orderBy('bpim')
            ->orderBy('indicador_producto')
            ->get();

        $text = '';
        foreach ($rows as $row) {
            $text .= $row->indicador_producto !== ''
                ? $row->indicador_producto.'-'.$row->bpim.'-'.$row->fuente.', '
                : $row->cuenta.'-'.$row->fuente.', ';
        }

        return $text;
    }

    /**
     * @return array{number: string, date: string}|null
     */
    private function rp(int $cdp, string $cdpDate): ?array
    {
        if ($cdpDate === '') {
            return null;
        }
        $row = $this->db->table('ccpetrp')
            ->select('consvigencia', 'fecha')
            ->where('idcdp', $cdp)
            ->whereNotIn('estado', ['N', 'R'])
            ->where('vigencia', substr($cdpDate, 0, 4))
            ->orderBy('consvigencia')
            ->orderBy('tipo_mov')
            ->first();

        return $row === null ? null : ['number' => (string) $row->consvigencia, 'date' => (string) $row->fecha];
    }

    private static function date(mixed $value): string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 && $value !== '0000-00-00' ? $value : '';
    }
}
