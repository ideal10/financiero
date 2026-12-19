<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Tercero;

use App\Audit\AuditAction;
use App\LegacyText;
use Illuminate\Database\Connection;

/**
 * Creates and edits third parties (`terceros`) and their bank accounts
 * (`teso_cuentas_terceros`), as vue/terceros/model/terceros.php did, each
 * in one transaction with its audit entries.
 *
 * Kept quirks, each with a test:
 * - a new third party takes the highest id plus one, and is active;
 * - names, company name and address are stored as the legacy screen stored
 *   them: strtoupper() (accented lowercase letters stay lowercase), then
 *   replaceChar() (marks go, so "Peña" is stored "PEnA"; commas and
 *   semicolons go) and strClean() (spaces collapse before "#" and quotes are
 *   removed, so "Cra 5 # 10" keeps two spaces); phones, e-mail and website
 *   as typed;
 * - a legal person stores the company name and no names, a natural person
 *   the names and no company name; an edit writes all five as posted;
 * - the third-party types are stored as "1"/"0";
 * - an edit keeps the person type, document type, document and check digit,
 *   and replaces the bank accounts;
 * - the audit logs name the function "Terceros" in `gen_auditoria` and the
 *   menu option in `auditoria`.
 *
 * Deliberate differences, each with a test:
 * - the server checks what the screen checked, and that the regime, the
 *   document type for the person type, the municipality of the department
 *   and each bank exist; a repeated document is refused before saving;
 * - the id is read with FOR UPDATE;
 * - a natural person with a NIT keeps its check digit (the legacy insert
 *   for natural persons left it out);
 * - an edit that removes every bank account removes them (the legacy edit
 *   skipped an empty list, so the last account could not be deleted);
 * - the edit's audit entries carry the third party's id (the legacy ones
 *   always said 1).
 */
final readonly class TerceroRecorder
{
    /** `gen_funciones.nombre` of third parties. */
    public const string AUDIT_FUNCTION = 'Terceros';

    public function __construct(private Connection $db, private TerceroCatalog $catalog)
    {
    }

    /**
     * @return int the new third party's id
     *
     * @throws InvalidTercero
     */
    public function create(TerceroForm $form, AuditoriaTercero $audit): int
    {
        return $this->db->transaction(function () use ($form, $audit): int {
            if (! $this->catalog->takesDocumentType($form->personType, $form->documentType)) {
                throw new InvalidTercero('El tipo de documento no corresponde al tipo de persona.');
            }
            if ($this->db->table('terceros')->where('cedulanit', $form->document)->exists()) {
                throw new InvalidTercero('El documento digitado ya existe.');
            }
            $this->checkReferences($form);

            $id = 1 + (int) $this->db->table('terceros')->lockForUpdate()->max('id_tercero');
            $legal = $form->isLegal();
            $this->db->table('terceros')->insert([
                'id_tercero' => $id,
                'nombre1' => $legal ? '' : self::clean($form->firstName),
                'nombre2' => $legal ? '' : self::clean($form->middleName),
                'apellido1' => $legal ? '' : self::clean($form->surname),
                'apellido2' => $legal ? '' : self::clean($form->secondSurname),
                'razonsocial' => $legal ? self::clean($form->companyName) : '',
                'tipodoc' => $form->documentType,
                'cedulanit' => $form->document,
                'codver' => $form->checkDigit(),
                'persona' => $form->personType,
                'estado' => 'S',
                ...$this->contact($form),
            ]);
            $this->insertAccounts($id, $form);
            $this->log($audit, AuditAction::Create, 'Crear', $id);

            return $id;
        });
    }

    /**
     * @throws InvalidTercero
     */
    public function update(int $id, TerceroForm $form, AuditoriaTercero $audit): void
    {
        $this->db->transaction(function () use ($id, $form, $audit): void {
            if (! $this->db->table('terceros')->where('id_tercero', $id)->lockForUpdate()->exists()) {
                throw new InvalidTercero('El tercero no existe.');
            }
            $this->checkReferences($form);

            $this->db->table('terceros')->where('id_tercero', $id)->update([
                'nombre1' => self::clean($form->firstName),
                'nombre2' => self::clean($form->middleName),
                'apellido1' => self::clean($form->surname),
                'apellido2' => self::clean($form->secondSurname),
                'razonsocial' => self::clean($form->companyName),
                ...$this->contact($form),
            ]);
            $this->db->table('teso_cuentas_terceros')->where('id_tercero', $id)->delete();
            $this->insertAccounts($id, $form);
            $this->log($audit, AuditAction::Edit, 'Editar', $id);
        });
    }

    /**
     * The columns both screens write besides the names.
     *
     * @return array<string, mixed>
     */
    private function contact(TerceroForm $form): array
    {
        return [
            'direccion' => self::clean($form->address),
            'telefono' => $form->phone,
            'celular' => $form->mobile,
            'email' => $form->email,
            'web' => $form->website,
            'depto' => $form->department,
            'mnpio' => $form->municipality,
            'regimen' => $form->regime,
            'contribuyente' => $form->isTaxpayer ? '1' : '0',
            'proveedor' => $form->isSupplier ? '1' : '0',
            'empleado' => $form->isEmployee ? '1' : '0',
        ];
    }

    /**
     * @throws InvalidTercero
     */
    private function checkReferences(TerceroForm $form): void
    {
        if (! $this->catalog->isRegime($form->regime)) {
            throw new InvalidTercero(TerceroForm::MISSING_IDENTITY);
        }
        if (! $this->catalog->isMunicipality($form->department, $form->municipality)) {
            throw new InvalidTercero('El municipio no pertenece al departamento.');
        }
        foreach ($form->accounts as $account) {
            if (! $this->catalog->isBank($account->bankCode)) {
                throw new InvalidTercero("El banco {$account->bankCode} no existe o está inactivo.");
            }
        }
    }

    private function insertAccounts(int $id, TerceroForm $form): void
    {
        $rows = array_map(static fn (CuentaBancariaTercero $account): array => [
            'id_tercero' => $id, 'tipo_cuenta' => $account->type, 'codigo_banco' => $account->bankCode, 'numero_cuenta' => $account->number,
        ], $form->accounts);
        if ($rows !== []) {
            $this->db->table('teso_cuentas_terceros')->insert($rows);
        }
    }

    /**
     * strClean(replaceChar(strtoupper($text))), as the legacy model stored names.
     */
    private static function clean(string $text): string
    {
        return LegacyText::clean(LegacyText::withoutAccents(strtoupper($text)));
    }

    private function log(AuditoriaTercero $audit, AuditAction $action, string $legacyAction, int $id): void
    {
        $functionId = (int) ($this->db->table('gen_funciones')->where('nombre', self::AUDIT_FUNCTION)->value('id') ?? 1);
        $this->db->table('gen_auditoria')->insert([
            'gen_funciones_id' => $functionId, 'accion' => $legacyAction, 'cedula' => mb_substr($audit->userDocument, 0, 15),
            'usuario' => mb_substr($audit->userName, 0, 25), 'ip' => mb_substr($audit->context->ipAddress, 0, 30), 'consecutivo' => (string) $id,
        ]);

        $context = $audit->context;
        if ($context->moduleId === 0) {
            return;
        }
        $this->db->table('auditoria')->insert([
            'modulo_id' => $context->moduleId, 'opcion_id' => $context->optionId, 'usuario_id' => $context->userId,
            'accion' => $action->value, 'ip' => $context->ipAddress, 'nombre_funcion' => ucfirst(strtolower($audit->optionName)),
            'fecha' => $context->recordedAt, 'consecutivo' => (string) $id, 'detalle' => '',
        ]);
    }
}
