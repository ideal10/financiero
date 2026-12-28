<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionIca;

use Illuminate\Database\Connection;

/**
 * Los datos de contacto de los contribuyentes de ICA: los de su establecimiento
 * y, lo que este no tenga, los del tercero.
 */
final readonly class ContribuyentesIca
{
    public const array NO_DATA = ['type' => '', 'address' => '', 'phone' => '', 'email' => '', 'establishment' => ''];

    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  list<string>  $documents
     * @return array<array-key, array{type: string, address: string, phone: string, email: string, establishment: string}>  documento => sus datos
     */
    public function of(array $documents): array
    {
        $found = [];
        foreach (array_chunk(array_values(array_unique($documents)), 500) as $chunk) {
            $people = $this->db->table('terceros as t')->leftJoin('docindentidad as d', 'd.id_tipodocid', '=', 't.tipodoc')
                ->whereIn('t.cedulanit', $chunk)->get(['t.cedulanit', 'd.nombre as tipo', 't.direccion', 't.telefono', 't.celular', 't.email']);
            foreach ($people as $row) {
                $found[$row->cedulanit] = [
                    'type' => trim((string) $row->tipo),
                    'address' => trim((string) $row->direccion),
                    'phone' => self::phone($row->telefono) ?: self::phone($row->celular),
                    'email' => trim((string) $row->email),
                    'establishment' => '',
                ];
            }
            // La columna es entera: un documento con letras valdría por otro. keyBy() deja el último: el activo más antiguo.
            $numbers = array_values(array_filter($chunk, ctype_digit(...)));
            foreach ($this->db->table('tesoestablecimiento')->whereIn('cedulanit', $numbers)->where('cedulanit', '<>', 0)->orderByRaw("estado = 'S'")->orderByDesc('id')->get()->keyBy('cedulanit') as $row) {
                $person = $found[$row->cedulanit] ?? self::NO_DATA;
                $found[$row->cedulanit] = [
                    'type' => $person['type'],
                    'address' => trim((string) $row->direccion) ?: $person['address'],
                    'phone' => self::phone($row->telefono) ?: $person['phone'],
                    'email' => trim((string) $row->correo) ?: $person['email'],
                    'establishment' => trim((string) $row->razonsocial),
                ];
            }
        }

        return $found;
    }

    /** El teléfono sin dato se guarda como 0. */
    private static function phone(mixed $phone): string
    {
        return trim(trim((string) $phone) === '0' ? '' : (string) $phone);
    }
}
