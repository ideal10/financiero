<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

use App\Audit\AuditAction;
use App\Audit\AuditDetail;
use App\Audit\AuditSnapshot;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\Cdp\AuditoriaCdpLog;

/**
 * Creates, edits and annuls contract registrations (`ccp_registro_contrato`,
 * its scope lines `ccp_registro_contrato_det` and its link to a principal
 * contract `ccp_registro_contrato_adiciones`), as
 * presupuesto_ccpet/registroContrato/models/registro_models.php did, each in
 * one transaction with its audit entries.
 *
 * Kept quirks, each with a test:
 * - the registration takes the year of its date and that year's highest
 *   number plus one;
 * - the contract number and the SECOP code are required, and unique among
 *   the year's registrations that are not annulled, for a contract (not an
 *   administrative act) that is not a reserve; an addition repeats its
 *   principal's, so it is not checked for uniqueness;
 * - the scope lines are tied to the registration by its number and year
 *   (`codigo`, `vigencia`): an edit replaces every line of both; an
 *   article's code goes into an int column, so "0100001" is
 *   stored as 100001;
 * - an edit writes the document type, contract type and act of the CDP's
 *   request (`plan_solicitud_cdp`), where the act is kept;
 * - with a procurement plan, the term and the guarantees may not both be
 *   empty;
 * - the audit log names the screen "Registro de contratos" in `auditoria`.
 *
 * Deliberate differences, each with a test:
 * - the server makes the checks the legacy screen made in the browser;
 * - the uniqueness of the contract number and SECOP code leaves additions
 *   out: they repeat their principal's, so the legacy check refused to
 *   save a principal that had additions;
 * - the CDP may not already have a registration of the year that is not
 *   annulled (the legacy picker hid them, the server did not check);
 * - the number is read with FOR UPDATE;
 * - a new registration does not delete the lines of another year's
 *   registration of the same number (the legacy insert did);
 * - an edit updates the registration by its id and keeps its year: a date
 *   of another year is refused (the legacy update matched no row and
 *   answered "Error en guardado!"), and saving without changes succeeds
 *   (it also answered an error, and skipped the lines and the files);
 * - an annulled registration is not edited, and only a pending one is
 *   annulled (one with an RP is approved);
 * - only the list of the chosen kind is saved (free items, or warehouse
 *   articles), not the hidden one;
 * - each action also writes `ccpet_auditoria` under the "Registro
 *   Contrato" function, which the PDF reads to name who registered it.
 */
final readonly class RegistroContratoRecorder
{
    public const string PENDING = 'S';

    public const string APPROVED = 'A';

    public const string ANNULLED = 'N';

    /** `ccpet_funciones.nombre` of contract registrations. */
    public const string AUDIT_FUNCTION = 'Registro Contrato';

    /** The columns of a registration its audit detail shows. */
    private const array AUDIT_FIELDS = [
        'fecha' => 'Fecha', 'cdp' => 'CDP', 'estado' => 'Estado', 'tipo_contrato_gobernacion' => 'Contrato de gobernación',
        'tipo_documento' => 'Tipo de documento', 'tipo_contrato' => 'Tipo de contrato', 'contrato' => 'Número de contrato',
        'es_adicion' => 'Es adición', 'es_reserva' => 'Es reserva', 'objeto' => 'Objeto', 'tercero' => 'Tercero',
        'cuenta_banco' => 'Cuenta bancaria', 'supervisor' => 'Supervisor', 'cesion_contrato' => 'Cesión', 'valor' => 'Valor',
        'plazo' => 'Duración (meses)', 'plazo_dias' => 'Duración (días)', 'fecha_inicio' => 'Fecha de inicio',
        'fecha_terminacion' => 'Fecha de terminación', 'garantias' => 'Garantías', 'forma_pago' => 'Forma de pago',
        'tipo_secop' => 'Tipo SECOP', 'secop_url' => 'URL SECOP', 'secop_codigo' => 'Código SECOP', 'ingresa_almacen' => 'Ingresa almacén',
    ];

    /** The columns of its scope lines. */
    private const array AUDIT_LINES = [
        'cod_articulo' => 'Artículo', 'descripcion' => 'Descripción', 'unidad' => 'Unidad', 'cantidad' => 'Cantidad',
        'valor_unitario' => 'Valor unitario', 'valor_total' => 'Subtotal',
    ];

    /** The name the legacy screen gave itself in `auditoria.nombre_funcion`. */
    public const string AUDIT_NAME = 'Registro de contratos';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{id: int, number: int}
     *
     * @throws InvalidRegistroContrato
     */
    public function create(RegistroContratoForm $form, AuditoriaCdp $audit): array
    {
        return $this->db->transaction(function () use ($form, $audit): array {
            $fiscalYear = $form->fiscalYear();
            $this->checkCdpIsFree($form->cdp, $fiscalYear);
            $this->checkRules($form, $form->cdp, $fiscalYear, null);
            $principalId = $this->principalId($form, $fiscalYear, null);

            $number = 1 + (int) $this->db->table('ccp_registro_contrato')->where('vigencia', $fiscalYear)->lockForUpdate()->max('codigo');
            $id = (int) $this->db->table('ccp_registro_contrato')->insertGetId([
                'codigo' => $number,
                'vigencia' => $fiscalYear,
                'cdp' => $form->cdp,
                'estado' => self::PENDING,
                'id_paa' => 0,
                'cod_paa' => 0,
                'modalidad' => '',
                'anexo' => '',
                ...$this->columns($form),
            ]);
            $this->insertItems($number, $fiscalYear, $form);
            if ($principalId !== null) {
                $this->db->table('ccp_registro_contrato_adiciones')->insert([
                    'registro_id' => $id, 'registro_id_principal' => $principalId, 'cdp' => $form->cdp, 'estado' => 'S',
                ]);
            }
            $saved = $this->snapshot($id);
            $this->log($audit, AuditAction::Create, 'Crear', $number, new AuditDetail(
                ['Registro' => "{$number} de {$fiscalYear}", ...$saved['fields']],
                array_values(self::AUDIT_LINES),
                $saved['lines'],
            ));

            return ['id' => $id, 'number' => $number];
        });
    }

    /**
     * @throws InvalidRegistroContrato
     */
    public function update(int $id, RegistroContratoForm $form, AuditoriaCdp $audit): void
    {
        $this->db->transaction(function () use ($id, $form, $audit): void {
            $stored = $this->db->table('ccp_registro_contrato')->where('id', $id)->lockForUpdate()->first();
            if ($stored === null) {
                throw new InvalidRegistroContrato('El registro de contrato no existe.');
            }
            if ($stored->estado === self::ANNULLED) {
                throw new InvalidRegistroContrato('El registro de contrato está anulado y no se puede editar.');
            }
            $fiscalYear = (string) $stored->vigencia;
            if ($form->fiscalYear() !== $fiscalYear) {
                throw new InvalidRegistroContrato("La fecha debe estar en la vigencia del registro ({$fiscalYear}).");
            }
            $number = (int) $stored->codigo;
            $cdp = (int) $stored->cdp;
            $before = $this->snapshot($id);
            $this->checkRules($form, $cdp, $fiscalYear, $id);
            $principalId = $this->principalId($form, $fiscalYear, $id);

            $requestId = $this->requestId($cdp, $fiscalYear);
            if ($requestId !== null) {
                $this->db->table('plan_solicitud_cdp')->where('id', $requestId)->update([
                    'tipo_contrato_o_acto' => $form->documentType,
                    'tipo_contrato' => $form->contractType,
                    'numero_acto' => (int) $form->actNumber,
                    'fecha_acto' => $form->actDate !== '' ? $form->actDate : '0000-00-00',
                ]);
            }

            $this->db->table('ccp_registro_contrato')->where('id', $id)->update($this->columns($form));
            $this->db->table('ccp_registro_contrato_det')->where('codigo', $number)->where('vigencia', $fiscalYear)->delete();
            $this->insertItems($number, $fiscalYear, $form);

            if ($principalId === null) {
                $this->db->table('ccp_registro_contrato_adiciones')->where('registro_id', $id)->update(['estado' => 'N']);
            } elseif ($this->db->table('ccp_registro_contrato_adiciones')->where('registro_id', $id)->exists()) {
                $this->db->table('ccp_registro_contrato_adiciones')->where('registro_id', $id)
                    ->update(['registro_id_principal' => $principalId, 'cdp' => $cdp, 'estado' => 'S']);
            } else {
                $this->db->table('ccp_registro_contrato_adiciones')->insert([
                    'registro_id' => $id, 'registro_id_principal' => $principalId, 'cdp' => $cdp, 'estado' => 'S',
                ]);
            }
            $after = $this->snapshot($id);
            $this->log($audit, AuditAction::Edit, 'Editar', $number, AuditDetail::changes(
                ['Registro' => "{$number} de {$fiscalYear}"],
                $before['fields'],
                $after['fields'],
                array_values(self::AUDIT_LINES),
                $before['lines'],
                $after['lines'],
            ));
        });
    }

    /**
     * Annuls a pending registration and its link to a principal contract.
     *
     * @throws InvalidRegistroContrato
     */
    public function annul(int $id, AuditoriaCdp $audit): void
    {
        $this->db->transaction(function () use ($id, $audit): void {
            $stored = $this->db->table('ccp_registro_contrato')->where('id', $id)->lockForUpdate()->first();
            if ($stored === null) {
                throw new InvalidRegistroContrato('El registro de contrato no existe.');
            }
            if ($stored->estado === self::ANNULLED) {
                throw new InvalidRegistroContrato('El registro de contrato ya está anulado.');
            }
            if ($stored->estado !== self::PENDING) {
                throw new InvalidRegistroContrato('El registro de contrato ya tiene RP (aprobado) y no se puede anular.');
            }

            $this->db->table('ccp_registro_contrato')->where('id', $id)->update(['estado' => self::ANNULLED]);
            $this->db->table('ccp_registro_contrato_adiciones')->where('registro_id', $id)->update(['estado' => 'N']);
            $this->log($audit, AuditAction::Annul, 'Anular', (int) $stored->codigo, AuditDetail::changes(
                ['Registro' => "{$stored->codigo} de {$stored->vigencia}", 'Objeto' => (string) $stored->objeto],
                ['Estado' => (string) $stored->estado],
                ['Estado' => self::ANNULLED],
            ));
        });
    }

    /**
     * The columns the screen sets, on create and on edit.
     *
     * @return array<string, mixed>
     */
    private function columns(RegistroContratoForm $form): array
    {
        return [
            'contrato' => $form->contractNumber,
            'fecha' => $form->date,
            'tercero' => $form->thirdParty,
            'valor' => $form->value,
            'plazo' => $form->months,
            'plazo_dias' => $form->days,
            'garantias' => $form->guarantees !== '' ? $form->guarantees : 'N',
            'objeto' => $form->purpose,
            'forma_pago' => $form->paymentTerms,
            'cuenta_banco' => $form->bankAccount,
            'fecha_inicio' => $form->startDate !== '' ? $form->startDate : null,
            'fecha_terminacion' => $form->endDate(),
            'secop_codigo' => $form->secopCode,
            'secop_url' => $form->secopUrl,
            'es_adicion' => $form->isAddition ? 1 : 0,
            'es_reserva' => $form->isReserve ? 1 : 0,
            'tipo_documento' => $form->documentType,
            'tipo_contrato' => $form->contractType,
            /* An int column, as the legacy table has it: a document with other characters is stored as 0. */
            'supervisor' => preg_match('/^\d{1,10}$/', $form->supervisor) === 1 && (int) $form->supervisor <= 2147483647 ? (int) $form->supervisor : 0,
            'ingresa_almacen' => $form->goesToWarehouse ? 'S' : 'N',
            'tipo_contrato_gobernacion' => $form->governmentType,
            'tipo_secop' => $form->secopType,
            'cesion_contrato' => $form->assignee,
        ];
    }

    private function insertItems(int $number, string $fiscalYear, RegistroContratoForm $form): void
    {
        $rows = array_map(static fn (ItemContrato $item): array => [
            'codigo' => $number,
            'vigencia' => $fiscalYear,
            'cod_articulo' => $item->articleCode !== null ? (int) $item->articleCode : 0,
            'descripcion' => $item->description,
            'unidad' => $item->unit,
            'cantidad' => $item->quantity,
            'valor_unitario' => $item->unitValue,
            'valor_total' => $item->total(),
        ], $form->items);
        if ($rows !== []) {
            $this->db->table('ccp_registro_contrato_det')->insert($rows);
        }
    }

    /**
     * @throws InvalidRegistroContrato
     */
    private function checkCdpIsFree(int $cdp, string $fiscalYear): void
    {
        $taken = $this->db->table('ccp_registro_contrato')
            ->where('cdp', $cdp)
            ->where('vigencia', $fiscalYear)
            ->where('estado', '!=', self::ANNULLED)
            ->value('codigo');
        if ($taken !== null) {
            throw new InvalidRegistroContrato("El CDP {$cdp} ya tiene el registro de contrato {$taken} en la vigencia {$fiscalYear}.");
        }
    }

    /**
     * @throws InvalidRegistroContrato
     */
    private function checkRules(RegistroContratoForm $form, int $cdp, string $fiscalYear, ?int $ownId): void
    {
        if ($form->needsContractNumber() && ! $form->isAddition) {
            if ($this->taken('contrato', $form->contractNumber, $fiscalYear, $ownId)) {
                throw new InvalidRegistroContrato('El número de contrato ya se encuentra registrado en la vigencia actual.');
            }
            if ($this->taken('secop_codigo', $form->secopCode, $fiscalYear, $ownId)) {
                throw new InvalidRegistroContrato('El código SECOP ya se encuentra registrado en la vigencia actual.');
            }
        }

        if ($form->months === '' && $form->guarantees === '' && $this->hasProcurementPlan($cdp, $fiscalYear)) {
            throw new InvalidRegistroContrato('La duración y las garantias son obligatorias llenarlas.');
        }
    }

    /**
     * Whether another registration of the year, not annulled nor an
     * addition, has $value in $column (spaces around it aside, as the
     * legacy TRIM() compared).
     */
    private function taken(string $column, string $value, string $fiscalYear, ?int $ownId): bool
    {
        $query = $this->db->table('ccp_registro_contrato')
            ->whereRaw("TRIM({$column}) = ?", [$value])
            ->where('vigencia', $fiscalYear)
            ->where('estado', '!=', self::ANNULLED)
            ->where(fn ($where) => $where->where('es_adicion', 0)->orWhereNull('es_adicion'));
        if ($ownId !== null) {
            $query->where('id', '!=', $ownId);
        }

        return $query->exists();
    }

    /**
     * The principal registration of an addition, which must be of the same
     * year, not annulled and not an addition itself; null when the
     * registration is not an addition.
     *
     * @throws InvalidRegistroContrato
     */
    private function principalId(RegistroContratoForm $form, string $fiscalYear, ?int $ownId): ?int
    {
        if (! $form->isAddition) {
            return null;
        }
        if ($form->principalId === $ownId) {
            throw new InvalidRegistroContrato('No puede seleccionar el mismo registro como consecutivo principal.');
        }
        $valid = $this->db->table('ccp_registro_contrato')
            ->where('id', $form->principalId)
            ->where('vigencia', $fiscalYear)
            ->where('estado', '!=', self::ANNULLED)
            ->where(fn ($query) => $query->where('es_adicion', 0)->orWhereNull('es_adicion'))
            ->exists();
        if (! $valid) {
            throw new InvalidRegistroContrato('El consecutivo principal no existe en la vigencia, está anulado o es una adición.');
        }

        return $form->principalId;
    }

    /**
     * The CDP request the CDP was made from (`ccpet_solicitud_cdp`).
     */
    private function requestId(int $cdp, string $fiscalYear): ?int
    {
        $id = $this->db->table('ccpet_solicitud_cdp')->where('consecutivo', $cdp)->where('vigencia', $fiscalYear)->value('id_solicitud_cdp');

        return $id === null || (int) $id === 0 ? null : (int) $id;
    }

    private function hasProcurementPlan(int $cdp, string $fiscalYear): bool
    {
        $requestId = $this->requestId($cdp, $fiscalYear);
        if ($requestId === null) {
            return false;
        }
        $planId = (int) ($this->db->table('plan_solicitud_cdp')->where('id', $requestId)->value('id_paa') ?? 0);

        return $planId !== 0 && (string) ($this->db->table('contraplancompras')->where('id', $planId)->value('codplan') ?? '0') !== '0';
    }

    private function log(AuditoriaCdp $audit, AuditAction $action, string $legacyAction, int $number, AuditDetail $detail): void
    {
        (new AuditoriaCdpLog($this->db, self::AUDIT_FUNCTION))->record(
            new AuditoriaCdp($audit->context, $audit->userDocument, $audit->userName, self::AUDIT_NAME),
            $action,
            $legacyAction,
            $number,
            $detail,
        );
    }

    /**
     * The registration's columns, principal and scope lines as its audit
     * detail shows them.
     *
     * @return array{fields: array<string, string>, lines: list<list<string>>}
     */
    private function snapshot(int $id): array
    {
        $row = $this->db->table('ccp_registro_contrato')->where('id', $id)->first();
        $fields = AuditSnapshot::fields($row, self::AUDIT_FIELDS);
        $principal = $this->db->table('ccp_registro_contrato_adiciones as ad')
            ->join('ccp_registro_contrato as prin', 'prin.id', '=', 'ad.registro_id_principal')
            ->where('ad.registro_id', $id)->where('ad.estado', 'S')->value('prin.codigo');
        $fields['Consecutivo principal'] = $principal === null ? '' : (string) $principal;

        return [
            'fields' => $fields,
            'lines' => AuditSnapshot::lines($this->db->table('ccp_registro_contrato_det')->where('codigo', $row->codigo ?? 0)->where('vigencia', $row->vigencia ?? '')->orderBy('id')->get(), self::AUDIT_LINES),
        ];
    }
}
