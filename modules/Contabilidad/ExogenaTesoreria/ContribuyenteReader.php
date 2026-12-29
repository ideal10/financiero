<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria;

use Illuminate\Database\Connection;

/**
 * What the property tax (1476) and industry and commerce (1481) reports print
 * about a taxpayer and the entity, as the columns are stored: the DIAN formats
 * take each part of the name on its own.
 */
final class ContribuyenteReader
{
    private const array BLANK = [
        'tipodoc' => '', 'apellido1' => '', 'apellido2' => '', 'nombre1' => '', 'nombre2' => '', 'razonsocial' => '',
        'direccion' => '', 'telefono' => '', 'celular' => '', 'email' => '',
    ];

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The years still open (admbloqueoanio), in the table's order.
     *
     * @return list<string>
     */
    public function vigencias(): array
    {
        return array_map(
            static fn (object $row): string => (string) $row->anio,
            $this->db->select("SELECT anio FROM admbloqueoanio WHERE bloqueado = 'N'"),
        );
    }

    /**
     * The first third party with that document; blanks when there is none.
     *
     * @return array<string, string>
     */
    public function tercero(string $document): array
    {
        $row = $this->db->table('terceros')->where('cedulanit', $document)->first(array_keys(self::BLANK));

        return array_map(static fn (mixed $value): string => (string) $value, (array) ($row ?? self::BLANK));
    }

    /**
     * The entity's department and municipality codes.
     *
     * @return array{depto: string, mnpio: string}
     */
    public function ubicacion(): array
    {
        $row = $this->db->table('configbasica')->first(['depto', 'mnpio']);

        return ['depto' => (string) ($row->depto ?? ''), 'mnpio' => (string) ($row->mnpio ?? '')];
    }
}
