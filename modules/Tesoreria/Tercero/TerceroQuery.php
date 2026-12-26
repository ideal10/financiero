<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Tercero;

use Illuminate\Database\Connection;

/**
 * A third party as the edit screen shows it, with its bank accounts
 * (get_data_edit() of the deleted vue/terceros/model/terceros.php).
 *
 * Deliberate difference, with a test: a person type, document type,
 * department or municipality that is no longer in its table still shows its
 * code (the legacy screen showed nothing and could not save the place).
 */
final readonly class TerceroQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $row = $this->db->table('terceros as t')
            ->leftJoin('personas as p', 'p.id_persona', '=', 't.persona')
            ->leftJoin('docindentidad as d', 'd.id_tipodocid', '=', 't.tipodoc')
            ->select('t.*', 'p.nombre as persona_nombre', 'd.nombre as tipodoc_nombre')
            ->where('t.id_tercero', $id)
            ->first();
        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row->id_tercero,
            'personType' => (int) $row->persona,
            'personTypeName' => (string) ($row->persona_nombre ?? $row->persona),
            'documentType' => (int) $row->tipodoc,
            'documentTypeName' => (string) ($row->tipodoc_nombre ?? $row->tipodoc),
            'document' => (string) $row->cedulanit,
            'checkDigit' => (string) $row->codver,
            'regime' => (int) $row->regimen,
            'firstName' => (string) $row->nombre1,
            'middleName' => (string) $row->nombre2,
            'surname' => (string) $row->apellido1,
            'secondSurname' => (string) $row->apellido2,
            'companyName' => (string) $row->razonsocial,
            'address' => (string) $row->direccion,
            'phone' => (string) $row->telefono,
            'mobile' => (string) $row->celular,
            'email' => (string) $row->email,
            'website' => (string) $row->web,
            'department' => (string) $row->depto,
            'municipality' => (string) $row->mnpio,
            'isTaxpayer' => $row->contribuyente === '1',
            'isSupplier' => $row->proveedor === '1',
            'isEmployee' => $row->empleado === '1',
            'status' => (string) $row->estado,
            'accounts' => $this->db->table('teso_cuentas_terceros as c')
                ->leftJoin('hum_bancosfun as b', 'b.codigo', '=', 'c.codigo_banco')
                ->select('c.tipo_cuenta', 'c.codigo_banco', 'c.numero_cuenta', 'b.nombre')
                ->where('c.id_tercero', $id)
                ->orderBy('c.id')
                ->get()
                ->map(static fn (object $account): array => [
                    'type' => (string) $account->tipo_cuenta,
                    'bank_code' => (string) $account->codigo_banco,
                    'bank_name' => (string) ($account->nombre ?? ''),
                    'number' => (string) $account->numero_cuenta,
                ])
                ->all(),
        ];
    }

    /**
     * The ids before and after it, 0 where there is none.
     *
     * @return array{previous: int, next: int}
     */
    public function neighbours(int $id): array
    {
        return [
            'previous' => (int) $this->db->table('terceros')->where('id_tercero', '<', $id)->max('id_tercero'),
            'next' => (int) $this->db->table('terceros')->where('id_tercero', '>', $id)->min('id_tercero'),
        ];
    }

    /**
     * Whether a third party already has the document. The document is a
     * bound value: the legacy check of the module screens
     * (validate_document() of the deleted vue/terceros/model/terceros.php)
     * wrote it into the SQL.
     */
    public function isDocumentTaken(string $document): bool
    {
        return $this->db->table('terceros')->where('cedulanit', $document)->exists();
    }

    /**
     * The identity an edit keeps.
     *
     * @return array{personType: int, documentType: int, document: string}|null
     */
    public function identity(int $id): ?array
    {
        $row = $this->db->table('terceros')->select('persona', 'tipodoc', 'cedulanit')->where('id_tercero', $id)->first();

        return $row === null ? null : ['personType' => (int) $row->persona, 'documentType' => (int) $row->tipodoc, 'document' => (string) $row->cedulanit];
    }
}
