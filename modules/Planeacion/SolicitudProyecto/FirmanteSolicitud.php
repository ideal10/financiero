<?php

declare(strict_types=1);

namespace Modules\Planeacion\SolicitudProyecto;

use App\Pdf\Signatory;
use Illuminate\Database\Connection;

/**
 * Quién firma la solicitud: el titular del cargo que encabeza el área que
 * solicita (`planaccargos` y `planestructura_terceros`), no el de Firmas pdf.
 * Se conserva de la pantalla anterior.
 */
final readonly class FirmanteSolicitud
{
    /** El cargo del que dependen los que encabezan un área. */
    private const int CARGO_SUPERIOR = 1;

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return list<Signatory>  vacía si el área no tiene cargo: se firma a mano
     */
    public function delArea(int $area): array
    {
        $cargo = $this->db->table('planaccargos')
            ->where('codpadre', self::CARGO_SUPERIOR)->where('dependencia', $area)->where('estado', 'S')
            ->orderBy('codcargo')->first(['codcargo', 'nombrecargo']);
        if ($cargo === null) {
            return [];
        }
        $documento = $this->db->table('planestructura_terceros')
            ->where('codcargo', (string) $cargo->codcargo)->where('estado', 'S')
            ->orderBy('codestter')->value('cedulanit');
        $tercero = $documento === null ? null : $this->db->table('terceros')->where('cedulanit', $documento)->first(['nombre1', 'nombre2', 'apellido1', 'apellido2']);
        $nombre = trim((string) preg_replace('/\s+/', ' ', implode(' ', (array) $tercero)));

        return [new Signatory(mb_strtoupper($nombre), mb_strtoupper(trim((string) $cargo->nombrecargo)))];
    }
}
