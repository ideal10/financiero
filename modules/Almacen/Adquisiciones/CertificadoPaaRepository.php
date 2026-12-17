<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;

/**
 * Reads a procurement plan certificate (`inve_certificado_paa`) with its
 * plan entry (`contraplancompras`) and products, through the query builder.
 * A query that fails reads as no rows.
 */
final class CertificadoPaaRepository
{
    private const array MONTHS = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
        7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The certificate with the given id, or null when there is none.
     */
    public function certificate(int $id): ?CertificadoPaa
    {
        $row = $this->first(
            $this->db->table('inve_certificado_paa as c')
                ->select(
                    'c.codigo',
                    'c.vigencia',
                    'c.fecha',
                    'c.estado',
                    'c.codigo_paa',
                    'c.valor_solicitado',
                    'p.descripcion',
                    'p.valorestvigactual',
                    'p.fechaestinicio',
                    'p.duracionest',
                    'p.dias',
                    'p.contacto_respon',
                    'm.nombre as modalidad',
                    'f.nombre as fuente',
                )
                ->leftJoin('contraplancompras as p', fn ($join) => $join->on('p.codplan', '=', 'c.codigo_paa')->on('p.vigencia', '=', 'c.vigencia'))
                ->leftJoin('plan_modalidad_seleccion as m', 'm.codigo', '=', 'p.modalidad')
                ->leftJoin('plan_fuentes_paa as f', 'f.codigo', '=', 'p.fuente')
                ->where('c.id', $id),
        );
        if ($row === []) {
            return null;
        }

        return new CertificadoPaa(
            number: (string) $row['codigo'],
            fiscalYear: (string) $row['vigencia'],
            date: self::date((string) $row['fecha']),
            issuedOn: (string) $row['fecha'],
            status: (string) $row['estado'],
            planCode: (string) $row['codigo_paa'],
            planDescription: (string) ($row['descripcion'] ?? ''),
            planValue: (float) ($row['valorestvigactual'] ?? 0),
            requestedValue: (float) $row['valor_solicitado'],
            procurementMethod: ModalidadSeleccion::label((string) ($row['modalidad'] ?? '')),
            fundingSource: (string) ($row['fuente'] ?? ''),
            contractingMonth: self::month((string) ($row['fechaestinicio'] ?? '')),
            duration: ListadoPaa::duration((int) ($row['duracionest'] ?? 0), (int) ($row['dias'] ?? 0)),
            responsible: trim((string) preg_replace('/\s+/u', ' ', (string) ($row['contacto_respon'] ?? ''))),
            products: $this->products($id),
        );
    }

    /**
     * @return list<array{code: string, name: string, entersWarehouse: bool}>
     */
    private function products(int $id): array
    {
        return array_map(static fn (array $row): array => [
            'code' => (string) $row['codigo_aprobado'],
            'name' => (string) $row['nombre'],
            'entersWarehouse' => (int) $row['ingresa_almacen'] === 1,
        ], $this->rows(
            $this->db->table('inve_certificado_paa_det')->select('codigo_aprobado', 'nombre', 'ingresa_almacen')->where('certificado_id', $id)->orderBy('id'),
        ));
    }

    /**
     * A Y-m-d date as d/m/Y; anything else is kept as given.
     */
    private static function date(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1
            ? $parts[3].'/'.$parts[2].'/'.$parts[1]
            : $date;
    }

    /**
     * The month name of a Y-m-d date, or '' when it has none.
     */
    private static function month(string $date): string
    {
        return preg_match('/^\d{4}-(\d{2})-\d{2}$/', $date, $parts) === 1
            ? self::MONTHS[(int) $parts[1]] ?? ''
            : '';
    }

    /**
     * The first row of the whole result (no LIMIT the legacy query did not have).
     *
     * @return array<string, mixed>
     */
    private function first(Builder $query): array
    {
        return $this->rows($query)[0] ?? [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        try {
            return $query->get()->map(fn (object $row): array => (array) $row)->all();
        } catch (QueryException) {
            return [];
        }
    }
}
