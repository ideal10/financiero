<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionIca;

use Illuminate\Database\Connection;

/**
 * Las actividades económicas (código CIIU) de las declaraciones de ICA.
 */
final readonly class ActividadesIca
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Las que tiene alguna declaración.
     *
     * @return array<array-key, string>  código => "código - nombre"
     */
    public function used(): array
    {
        $codes = $this->db->table('tesoindustria_ciiu')->distinct()->orderBy('codigociiu')->pluck('codigociiu')->map(strval(...))->all();
        $names = $this->names($codes);

        return array_combine($codes, array_map(static fn (string $code): string => implode(' - ', array_filter([$code, $names[$code] ?? ''])), $codes));
    }

    /**
     * Los nombres, de la última versión del CIIU que los tenga.
     *
     * @param  list<string>  $codes
     * @return array<array-key, string>  código => nombre
     */
    public function names(array $codes): array
    {
        $names = [];
        foreach ($this->db->table('codigosciiu')->whereIn('codigo', $codes)->orderBy('version')->get(['codigo', 'nombre']) as $row) {
            // Las versiones viejas repiten el código al comenzar el nombre.
            $names[$row->codigo] = mb_ucfirst(trim((string) preg_replace('/^'.preg_quote((string) $row->codigo, '/').'\s+/', '', trim((string) $row->nombre, " \n\t\""))));
        }

        return $names;
    }

    /**
     * Las de unas declaraciones, por código.
     *
     * @param  list<int>  $declarations
     * @return array<int, list<array{code: string, rate: float, income: float, tax: float}>>  declaración => sus actividades
     */
    public function of(array $declarations): array
    {
        $found = [];
        foreach (array_chunk(array_values(array_unique($declarations)), 500) as $chunk) {
            foreach ($this->db->table('tesoindustria_ciiu')->whereIn('id_industria', $chunk)->orderBy('codigociiu')->get() as $row) {
                $found[(int) $row->id_industria][] = [
                    'code' => (string) $row->codigociiu,
                    'rate' => (float) $row->tarifa,
                    'income' => (float) $row->ingreso,
                    'tax' => (float) $row->valor,
                ];
            }
        }

        return $found;
    }
}
