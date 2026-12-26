<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;

/**
 * Reads a procurement plan certificate (`inve_certificado_paa`) with its
 * products, through the query builder. The plan entry's data are those the
 * certificate kept from when it was asked for; the entry (`contraplancompras`) is
 * only read for one that has none. A query that fails reads as no rows.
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
                    'c.informacion',
                    'c.paa_descripcion',
                    'c.paa_valor',
                    'c.paa_modalidad',
                    'c.paa_fuente',
                    'c.paa_inicio',
                    'c.paa_meses',
                    'c.paa_dias',
                    'c.paa_responsable',
                    'c.paa_registro',
                    'c.paa_valor_total',
                    'c.paa_vigencias_futuras',
                    'c.paa_estado_futuras',
                    'c.paa_codigos',
                    'p.descripcion',
                    'p.valorestvigactual',
                    'p.fechaestinicio',
                    'p.duracionest',
                    'p.dias',
                    'p.contacto_respon',
                    'p.fecharegistro',
                    'p.valortotalest',
                    'p.requierevigfut',
                    'p.estadovigfut',
                    'p.codigosunspsc',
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
            planDescription: (string) ($row['paa_descripcion'] ?? $row['descripcion'] ?? ''),
            planValue: (float) ($row['paa_valor'] ?? $row['valorestvigactual'] ?? 0),
            requestedValue: (float) $row['valor_solicitado'],
            procurementMethod: ModalidadSeleccion::label((string) ($row['paa_modalidad'] ?? $row['modalidad'] ?? '')),
            fundingSource: (string) ($row['paa_fuente'] ?? $row['fuente'] ?? ''),
            contractingMonth: self::month((string) ($row['paa_inicio'] ?? $row['fechaestinicio'] ?? '')),
            duration: ListadoPaa::duration((int) ($row['paa_meses'] ?? $row['duracionest'] ?? 0), (int) ($row['paa_dias'] ?? $row['dias'] ?? 0)),
            responsible: trim((string) preg_replace('/\s+/u', ' ', (string) ($row['paa_responsable'] ?? $row['contacto_respon'] ?? ''))),
            products: $this->products($id),
            complement: (string) $row['informacion'],
            planRegisteredOn: self::date((string) ($row['paa_registro'] ?? $row['fecharegistro'] ?? '')),
            planStart: self::date((string) ($row['paa_inicio'] ?? $row['fechaestinicio'] ?? '')),
            planTotal: (float) ($row['paa_valor_total'] ?? $row['valortotalest'] ?? 0),
            futureYears: (string) ($row['paa_vigencias_futuras'] ?? $row['requierevigfut'] ?? ''),
            futureStatus: (string) ($row['paa_estado_futuras'] ?? $row['estadovigfut'] ?? ''),
            planCodes: TextoPaa::codes((string) ($row['paa_codigos'] ?? $row['codigosunspsc'] ?? '')),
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
