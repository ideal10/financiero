<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Tercero;

use Illuminate\Database\Connection;

/**
 * The lists the third-party form picks from, as the deleted
 * vue/terceros/model/terceros.php read them: person types, regimes (the placeholder 0 left out), document
 * types with the person types that take them (`documentopersona`),
 * departments by name, municipalities by code and active banks by code.
 */
final readonly class TerceroCatalog
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    public function personTypes(): array
    {
        return $this->list('personas', 'id_persona', fn ($query) => $query->where('estado', '1'));
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    public function regimes(): array
    {
        return $this->list('regimen', 'id_regimen', fn ($query) => $query->where('estado', '1')->where('id_regimen', '>', 0));
    }

    /**
     * @return list<array{id: int, name: string, personType: int}>
     */
    public function documentTypes(): array
    {
        return $this->db->table('docindentidad as doc')
            ->join('documentopersona as tipo', 'doc.id_tipodocid', '=', 'tipo.tipodoc')
            ->select('doc.id_tipodocid', 'doc.nombre', 'tipo.persona')
            ->where('doc.estado', '1')
            ->orderBy('doc.id_tipodocid')
            ->orderBy('tipo.persona')
            ->get()
            ->map(static fn (object $row): array => ['id' => (int) $row->id_tipodocid, 'name' => (string) $row->nombre, 'personType' => (int) $row->persona])
            ->all();
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function departments(): array
    {
        return $this->db->table('danedpto')->select('danedpto', 'nombredpto')->orderBy('nombredpto')->get()
            ->map(static fn (object $row): array => ['code' => (string) $row->danedpto, 'name' => (string) $row->nombredpto])
            ->all();
    }

    /**
     * @return list<array{department: string, code: string, name: string}>
     */
    public function municipalities(): array
    {
        return $this->db->table('danemnpio')->select('danedpto', 'danemnpio', 'nom_mnpio')->orderBy('danemnpio')->get()
            ->map(static fn (object $row): array => ['department' => (string) $row->danedpto, 'code' => (string) $row->danemnpio, 'name' => (string) $row->nom_mnpio])
            ->all();
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function banks(): array
    {
        return $this->db->table('hum_bancosfun')->select('codigo', 'nombre')->where('estado', 'S')->orderBy('codigo')->get()
            ->map(static fn (object $row): array => ['code' => (string) $row->codigo, 'name' => (string) $row->nombre])
            ->all();
    }

    public function isRegime(int $regime): bool
    {
        return $this->db->table('regimen')->where('id_regimen', $regime)->where('id_regimen', '>', 0)->where('estado', '1')->exists();
    }

    public function takesDocumentType(int $personType, int $documentType): bool
    {
        return $this->db->table('docindentidad as doc')
            ->join('documentopersona as tipo', 'doc.id_tipodocid', '=', 'tipo.tipodoc')
            ->where('doc.estado', '1')
            ->where('doc.id_tipodocid', $documentType)
            ->where('tipo.persona', $personType)
            ->exists();
    }

    public function isMunicipality(string $department, string $municipality): bool
    {
        return $this->db->table('danemnpio')->where('danedpto', $department)->where('danemnpio', $municipality)->exists();
    }

    public function isBank(string $code): bool
    {
        return $this->db->table('hum_bancosfun')->where('codigo', $code)->where('estado', 'S')->exists();
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function list(string $table, string $key, callable $where): array
    {
        $query = $this->db->table($table)->select($key, 'nombre')->orderBy($key);
        $where($query);

        return $query->get()->map(static fn (object $row): array => ['id' => (int) $row->{$key}, 'name' => (string) $row->nombre])->all();
    }
}
