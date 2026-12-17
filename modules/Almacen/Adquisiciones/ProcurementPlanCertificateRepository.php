<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use App\Query;
use mysqli;
use mysqli_sql_exception;
use RuntimeException;

/**
 * Reads a procurement plan certificate (`inve_certificado_paa`) with its
 * plan entry (`contraplancompras`) and products. Every query is a prepared
 * statement; a query that fails reads as no rows.
 */
final class ProcurementPlanCertificateRepository
{
    private const array MONTHS = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
        7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The certificate with the given id, or null when there is none.
     */
    public function certificate(int $id): ?ProcurementPlanCertificate
    {
        $row = $this->first(
            'SELECT c.codigo, c.vigencia, c.fecha, c.estado, c.codigo_paa, c.valor_solicitado,
                    p.descripcion, p.valorestvigactual, p.fechaestinicio, p.duracionest, p.dias, p.contacto_respon,
                    m.nombre AS modalidad, f.nombre AS fuente
               FROM inve_certificado_paa AS c
               LEFT JOIN contraplancompras AS p ON p.codplan = c.codigo_paa AND p.vigencia = c.vigencia
               LEFT JOIN plan_modalidad_seleccion AS m ON m.codigo = p.modalidad
               LEFT JOIN plan_fuentes_paa AS f ON f.codigo = p.fuente
              WHERE c.id = ?',
            [$id],
        );
        if ($row === []) {
            return null;
        }

        return new ProcurementPlanCertificate(
            number: (string) $row['codigo'],
            fiscalYear: (string) $row['vigencia'],
            date: self::date((string) $row['fecha']),
            issuedOn: (string) $row['fecha'],
            status: (string) $row['estado'],
            planCode: (string) $row['codigo_paa'],
            planDescription: (string) ($row['descripcion'] ?? ''),
            planValue: (float) ($row['valorestvigactual'] ?? 0),
            requestedValue: (float) $row['valor_solicitado'],
            procurementMethod: ProcurementMethod::label((string) ($row['modalidad'] ?? '')),
            fundingSource: (string) ($row['fuente'] ?? ''),
            contractingMonth: self::month((string) ($row['fechaestinicio'] ?? '')),
            duration: ProcurementPlanList::duration((int) ($row['duracionest'] ?? 0), (int) ($row['dias'] ?? 0)),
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
            'SELECT codigo_aprobado, nombre, ingresa_almacen FROM inve_certificado_paa_det WHERE certificado_id = ? ORDER BY id',
            [$id],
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
     * @param  list<scalar|null>  $parameters
     * @return array<string, mixed>
     */
    private function first(string $sql, array $parameters): array
    {
        return $this->rows($sql, $parameters)[0] ?? [];
    }

    /**
     * @param  list<scalar|null>  $parameters
     * @return list<array<string, mixed>>
     */
    private function rows(string $sql, array $parameters): array
    {
        try {
            return Query::select($this->connection, $sql, $parameters);
        } catch (RuntimeException|mysqli_sql_exception) {
            return [];
        }
    }
}
