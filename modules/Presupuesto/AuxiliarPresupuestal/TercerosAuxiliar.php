<?php

declare(strict_types=1);

namespace Modules\Presupuesto\AuxiliarPresupuestal;

use Modules\Tesoreria\Tercero\TerceroRecord;
use Illuminate\Database\Connection;

/**
 * El tercero de cada documento del auxiliar como lo mostraba la legacy
 * (`getTercero()`): "documento-nombre", con la razón social o los nombres y
 * apellidos sin espacios repetidos. Se leen todos juntos, no uno por fila.
 */
final class TercerosAuxiliar
{
    /** @var array<string, string> */
    private array $porDocumento = [];

    /** @var array<string, string> */
    private array $porNombre = [];

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * "documento-nombre" de cada documento. Uno que no está en `terceros`
     * queda solo con el documento (la legacy mostraba "-").
     *
     * @param  list<string>  $documentos
     * @return array<string, string>
     */
    public function nombres(array $documentos): array
    {
        $faltan = array_values(array_diff(array_unique(array_filter(array_map('trim', $documentos), fn (string $doc): bool => $doc !== '')), array_keys($this->porDocumento)));
        foreach (array_chunk($faltan, 500) as $lote) {
            foreach ($this->db->table('terceros')->whereIn('cedulanit', $lote)->get(['cedulanit', ...TerceroRecord::NAME_COLUMNS]) as $fila) {
                $this->porDocumento[(string) $fila->cedulanit] ??= (string) $fila->cedulanit.'-'.TerceroRecord::name($fila);
            }
            foreach ($lote as $documento) {
                $this->porDocumento[$documento] ??= $documento;
            }
        }

        return $this->porDocumento;
    }

    /**
     * El tercero de una disponibilidad, que guarda el nombre de quien la
     * solicita y no su documento: el primero de `terceros` con esa razón
     * social o esos nombres y apellidos, como la legacy; si no hay, el
     * nombre como está.
     */
    public function porNombre(string $nombre): string
    {
        if ($nombre === '') {
            return '';
        }
        if (! isset($this->porNombre[$nombre])) {
            $fila = $this->db->table('terceros')
                ->whereRaw("CONCAT(nombre1, ' ', nombre2, ' ', apellido1, ' ', apellido2) = ?", [$nombre])
                ->orWhere('razonsocial', $nombre)
                ->first(['cedulanit', ...TerceroRecord::NAME_COLUMNS]);
            $this->porNombre[$nombre] = $fila === null ? trim($nombre) : (string) $fila->cedulanit.'-'.TerceroRecord::name($fila);
        }

        return $this->porNombre[$nombre];
    }
}
