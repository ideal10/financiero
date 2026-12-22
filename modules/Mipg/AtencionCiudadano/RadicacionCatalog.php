<?php

declare(strict_types=1);

namespace Modules\Mipg\AtencionCiudadano;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * What a filing is made of: its types (`plantiporadicacion`, radotar RA),
 * the dependencies, the employees who can be responsible for it and the
 * senders' contact details.
 */
final class RadicacionCatalog
{
    /** `mrecepcion`, value => label. */
    public const array RECEPTIONS = [
        'O' => 'Oficio',
        'F' => 'Formato PQRSDF',
        'E' => 'Correo electrónico',
        'P' => 'Página web',
    ];

    /** `plantiporadicacion.clasificacion`, value => label. */
    public const array CLASSIFICATIONS = [
        'N' => 'Ninguno',
        'P' => 'Petición',
        'Q' => 'Queja',
        'R' => 'Reclamo',
        'S' => 'Sugerencia',
        'D' => 'Denuncia',
        'F' => 'Felicitación',
    ];

    /** The name buscaresponsable() and buscatercero2() gave: surnames first, or the legal name of a company. */
    public const string PERSON_NAME = "IF(t.persona = 1, t.razonsocial, CONCAT_WS(' ', NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.nombre1, ''), NULLIF(t.nombre2, '')))";

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The active types by name; $current is listed even when it is not
     * active any more, so a filing that has it can still be edited.
     *
     * @param  string  $use  `radotar`: RA for the filings, TA for the internal tasks
     * @return list<array{code: int, name: string, days: int, day_type: string, term: string, needs_file: bool}>
     */
    public function types(?int $current = null, string $use = 'RA'): array
    {
        return $this->db->table('plantiporadicacion')
            ->where(fn (Builder $query): Builder => $query
                ->where(fn (Builder $active): Builder => $active->where('estado', 'S')->where('radotar', $use))
                ->when($current !== null, fn (Builder $kept): Builder => $kept->orWhere('codigo', $current)))
            ->orderBy('nombre')
            ->get()
            ->map(fn (object $row): array => self::type($row))
            ->all();
    }

    /**
     * @return array{code: int, name: string, days: int, day_type: string, term: string, needs_file: bool}|null
     */
    public function typeOf(int $code): ?array
    {
        $row = $this->db->table('plantiporadicacion')->where('codigo', $code)->first();

        return $row === null ? null : self::type($row);
    }

    /**
     * @return list<array{code: int, name: string}>
     */
    public function dependencies(): array
    {
        return $this->db->table('planacareas')->where('estado', 'S')->orderBy('codarea')->get()
            ->map(fn (object $row): array => ['code' => (int) $row->codarea, 'name' => (string) $row->nombrearea])
            ->all();
    }

    /**
     * The employees with an active position, by surnames; one who holds
     * two positions is listed once for each.
     *
     * @return list<array{document: string, name: string, position: int, position_name: string}>
     */
    public function employees(): array
    {
        return $this->employeesQuery()->get()->map(fn (object $row): array => self::employee($row))->all();
    }

    /**
     * @return array{document: string, name: string, position: int, position_name: string}|null
     */
    public function findEmployee(string $document, int $position): ?array
    {
        $row = $this->employeesQuery()->where('pt.cedulanit', $document)->where('c.codcargo', $position)->first();

        return $row === null ? null : self::employee($row);
    }

    /**
     * An active third party and where to answer them, with the texts the
     * legacy screen wrote for what is missing.
     *
     * @return array{document: string, name: string, address: string, phone: string, mobile: string, email: string}|null
     */
    public function sender(string $document): ?array
    {
        $row = $this->db->table('terceros as t')
            ->select('t.cedulanit', 't.direccion', 't.telefono', 't.celular', 't.email')
            ->selectRaw(self::PERSON_NAME.' AS nombre')
            ->where('t.cedulanit', $document)->where('t.estado', 'S')->first();
        if ($document === '' || $row === null) {
            return null;
        }
        $text = fn (mixed $value, string $missing): string => trim((string) $value) === '' ? $missing : trim((string) $value);

        return [
            'document' => (string) $row->cedulanit,
            'name' => trim((string) $row->nombre),
            'address' => $text($row->direccion, 'Sin Dirección de Correo'),
            'phone' => $text($row->telefono, 'Sin Numero Telefónico'),
            'mobile' => $text($row->celular, 'Sin Numero Celular'),
            'email' => $text($row->email, 'Sin Correo Electrónico'),
        ];
    }

    private function employeesQuery(): Builder
    {
        return $this->db->table('planestructura_terceros as pt')
            ->join('terceros as t', 't.cedulanit', '=', 'pt.cedulanit')
            ->join('planaccargos as c', 'c.codcargo', '=', 'pt.codcargo')
            ->select('t.cedulanit', 'c.codcargo', 'c.nombrecargo')
            ->selectRaw(self::PERSON_NAME.' AS nombre')
            ->where('pt.estado', 'S')
            ->orderBy('t.apellido1')->orderBy('t.apellido2')->orderBy('t.nombre1')->orderBy('t.nombre2');
    }

    /**
     * @return array{document: string, name: string, position: int, position_name: string}
     */
    private static function employee(object $row): array
    {
        return [
            'document' => (string) $row->cedulanit,
            'name' => trim((string) $row->nombre),
            'position' => (int) $row->codcargo,
            'position_name' => (string) $row->nombrecargo,
        ];
    }

    /**
     * @return array{code: int, name: string, days: int, day_type: string, term: string, needs_file: bool}
     */
    private static function type(object $row): array
    {
        return [
            'code' => (int) $row->codigo,
            'name' => trim((string) $row->nombre),
            'days' => (int) $row->dias,
            'day_type' => (string) $row->tdias,
            'term' => PlazoRespuesta::label((int) $row->dias, (string) $row->tdias),
            'needs_file' => (string) $row->adjunto === 'S',
        ];
    }
}
