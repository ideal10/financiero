<?php

declare(strict_types=1);

namespace Modules\Mipg\Entidad;

use Illuminate\Database\Connection;

/**
 * The data of the entity (`configbasica`, one row), the e-mail of each module
 * (`configbasica_modulos`) and what their form chooses from.
 */
final class EntidadRepository
{
    public const int SEARCH_LIMIT = 100;

    private const string PERSON_NAME = "CONCAT_WS(' ', NULLIF(TRIM(razonsocial), ''), NULLIF(TRIM(nombre1), ''), NULLIF(TRIM(nombre2), ''), NULLIF(TRIM(apellido1), ''), NULLIF(TRIM(apellido2), ''))";

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The saved data by the names of EntidadForm; empty in a database without
     * the row.
     *
     * @return array{texts: array<string, string>, choices: array<string, string>, department: string, municipality: string, third_parties: array<string, array{document: string, name: string}>, emails: list<array{id: int, name: string, email: string}>}
     */
    public function settings(): array
    {
        $row = (array) $this->db->table('configbasica')->first();
        $value = fn (string $column): string => (string) ($row[$column] ?? '');

        return [
            'texts' => array_map(fn (array $field): string => $value($field[0]), EntidadForm::TEXTS),
            'choices' => array_map(fn (array $field): string => $value($field[0]), EntidadForm::CHOICES),
            'department' => $value('depto'),
            'municipality' => $value('mnpio'),
            'third_parties' => array_map(
                fn (array $field): array => ['document' => $value($field[0]) === '0' ? '' : $value($field[0]), 'name' => trim($value($field[1]))],
                EntidadForm::THIRD_PARTIES,
            ),
            'emails' => $this->emails(),
        ];
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function departments(): array
    {
        return $this->db->table('danedpto')->select('danedpto as code', 'nombredpto as name')->orderBy('nombredpto')->get()
            ->map(fn (object $row): array => ['code' => (string) $row->code, 'name' => (string) $row->name])
            ->all();
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function municipalities(string $department): array
    {
        return $this->db->table('danemnpio')->select('danemnpio as code', 'nom_mnpio as name')->where('danedpto', $department)->orderBy('nom_mnpio')->get()
            ->map(fn (object $row): array => ['code' => (string) $row->code, 'name' => (string) $row->name])
            ->all();
    }

    /**
     * The active third parties whose name or document has the text, the
     * first SEARCH_LIMIT of them.
     *
     * @return list<array{document: string, name: string}>
     */
    public function thirdParties(string $search): array
    {
        return $this->db->table('terceros')->select('cedulanit')->selectRaw(self::PERSON_NAME.' AS nombre')
            ->where('estado', 'S')
            ->whereRaw("CONCAT(cedulanit, ' ', ".self::PERSON_NAME.') LIKE ?', ['%'.addcslashes($search, '%_\\').'%'])
            ->orderBy('nombre')
            ->limit(self::SEARCH_LIMIT)
            ->get()
            ->map(fn (object $row): array => ['document' => (string) $row->cedulanit, 'name' => (string) $row->nombre])
            ->all();
    }

    /**
     * The active modules, as the menu names them.
     *
     * @return list<array{id: int, name: string, email: string}>
     */
    private function emails(): array
    {
        return $this->db->table('modulos as m')->leftJoin('configbasica_modulos as c', 'c.modulo_id', '=', 'm.id_modulo')
            ->select('m.id_modulo', 'm.nombre', 'c.correo')
            ->where('m.estado', '1')
            ->orderBy('m.nombre')
            ->get()
            ->map(fn (object $row): array => ['id' => (int) $row->id_modulo, 'name' => (string) $row->nombre, 'email' => (string) $row->correo])
            ->all();
    }
}
