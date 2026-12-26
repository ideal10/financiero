<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use Modules\Almacen\SolicitudPaa\DatosSolicitudCertificado;
use mysqli;

/**
 * Issues a procurement plan certificate (only from an approved request, see
 * Modules\Almacen\SolicitudPaa\AprobacionPaaRecorder), changes its date
 * or what enters the warehouse, and annuls it.
 *
 * A certificate keeps the entry's data as they were when it was asked for,
 * so a later modification of the entry does not change what was signed.
 */
final readonly class CertificadoPaaRecorder
{
    use TransaccionPaa;

    public const string AUDIT_FUNCTION = 'Certificado de PAA';

    private const string ACTIVE = 'S';

    public function __construct(private mysqli $connection, private PaaCatalog $catalog)
    {
    }

    /**
     * Inside the transaction its caller opened, with the entry locked and
     * the balance checked.
     *
     * @param  Paa  $entry  as it is certified
     * @param  string  $date  Y-m-d
     * @param  list<string>  $codes  the entry's codes it certifies
     * @param  list<string>  $warehouseCodes  those that enter the warehouse
     * @param  string  $requestNumber  the request it comes from
     * @return array{id: int, number: int}
     */
    public function issue(Paa $entry, string $date, float $value, string $complement, array $codes, array $warehouseCodes, string $requestNumber, AuditContext $audit): array
    {
        $number = 1 + (int) (Query::select(
            $this->connection,
            'SELECT MAX(codigo) AS ultimo FROM inve_certificado_paa WHERE vigencia = ? FOR UPDATE',
            [$entry->fiscalYear],
        )[0]['ultimo'] ?? 0);
        // The names as the catalogs have them, as the certificate always read them.
        $method = array_column($this->catalog->methods(), 'name', 'code')[$entry->method] ?? '';
        $source = array_column($this->catalog->sources(), 'name', 'code')[$entry->source] ?? '';
        Query::execute(
            $this->connection,
            'INSERT INTO inve_certificado_paa (vigencia, codigo, codigo_paa, fecha, descripcion, valor_solicitado, estado, informacion,
                paa_descripcion, paa_valor, paa_modalidad, paa_fuente, paa_inicio, paa_meses, paa_dias, paa_responsable, paa_registro, paa_valor_total, paa_vigencias_futuras, paa_estado_futuras, paa_codigos)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $entry->fiscalYear, $number, $entry->number, $date, $entry->description, $value, self::ACTIVE, $complement,
                $entry->description, $entry->currentYear, $method, $source, $entry->startDate, $entry->months, $entry->days, $entry->responsible,
                $entry->registeredOn, $entry->total, $entry->futureYears, $entry->futureStatus, implode('-', $entry->codes),
            ],
        );
        $id = (int) $this->connection->insert_id;

        $lines = [];
        foreach ($this->catalog->products($codes) as $product) {
            $entersWarehouse = in_array($product['code'], $warehouseCodes, true);
            Query::execute(
                $this->connection,
                'INSERT INTO inve_certificado_paa_det (certificado_id, codigo_aprobado, nombre, ingresa_almacen) VALUES (?, ?, ?, ?)',
                [$id, $product['code'], $product['name'] === '' ? 'Nombre no encontrado' : $product['name'], (int) $entersWarehouse],
            );
            $lines[] = [$product['code'], $product['name'], $entersWarehouse ? 'Sí' : 'No'];
        }

        $this->record($audit, AuditAction::Create, (string) $number, new AuditDetail([
            'Certificado' => (string) $number,
            'Vigencia' => $entry->fiscalYear,
            'Solicitud' => $requestNumber,
            'PAA' => $entry->number,
            'Fecha' => $date,
            'Valor certificado' => AuditDetail::amount($value),
            'Información complementaria' => $complement,
        ], ['Código UNSPSC', 'Nombre', 'Ingresa almacén'], $lines));

        return ['id' => $id, 'number' => $number];
    }

    /**
     * Whether it was issued by approving a request.
     */
    public function isRequested(int $id): bool
    {
        return Query::select($this->connection, 'SELECT id FROM inve_solicitud_paa WHERE certificado_id = ? LIMIT 1', [$id]) !== [];
    }

    /**
     * Changes the date of a certificate issued before the requests existed.
     * One that was requested takes another only from the screen that approves
     * them.
     *
     * @param  string  $date  Y-m-d, within its year
     *
     * @throws InvalidPaa
     */
    public function changeUnrequestedDate(int $id, string $date, AuditContext $audit): void
    {
        if ($this->isRequested($id)) {
            throw new InvalidPaa('La fecha de este certificado se cambia en Aprobar solicitudes.');
        }
        $this->change($id, $date, null, $audit);
    }

    /**
     * @param  string  $date  Y-m-d, within its year
     * @param  ?list<string>  $warehouseCodes  its codes that enter the warehouse; null leaves them as they are
     *
     * @throws InvalidPaa
     */
    public function change(int $id, string $date, ?array $warehouseCodes, AuditContext $audit): void
    {
        $this->transaction(function () use ($id, $date, $warehouseCodes, $audit): void {
            $row = $this->active($id);
            $year = (string) $row['vigencia'];
            DatosSolicitudCertificado::assertDate($date, $year);
            (new SolicitudesCdpCertificado($this->connection))->assertDate($id, $date);
            if (! in_array($year, $this->catalog->fiscalYears(), true)) {
                throw new InvalidPaa("La vigencia {$year} está bloqueada.");
            }
            $products = Query::select($this->connection, 'SELECT id, codigo_aprobado, ingresa_almacen FROM inve_certificado_paa_det WHERE certificado_id = ? ORDER BY id', [$id]);
            $codes = array_map(static fn (array $product): string => (string) $product['codigo_aprobado'], $products);
            $before = array_values(array_filter($codes, static fn (int $line): bool => (int) $products[$line]['ingresa_almacen'] === 1, ARRAY_FILTER_USE_KEY));
            $after = $warehouseCodes === null ? $before : array_values(array_intersect($codes, $warehouseCodes));
            if ($date === (string) $row['fecha'] && $before === $after) {
                throw new InvalidPaa('No hay cambios por guardar.');
            }
            Query::execute($this->connection, 'UPDATE inve_certificado_paa SET fecha = ? WHERE id = ?', [$date, $id]);
            foreach ($products as $line => $product) {
                Query::execute($this->connection, 'UPDATE inve_certificado_paa_det SET ingresa_almacen = ? WHERE id = ?', [(int) in_array($codes[$line], $after, true), $product['id']]);
            }
            $this->record($audit, AuditAction::Edit, (string) $row['codigo'], AuditDetail::changes(
                self::context($row),
                ['Fecha' => (string) $row['fecha'], 'Códigos que ingresan al almacén' => $before === [] ? 'Ninguno' : implode(', ', $before)],
                ['Fecha' => $date, 'Códigos que ingresan al almacén' => $after === [] ? 'Ninguno' : implode(', ', $after)],
            ));
        });
    }

    /**
     * Its value goes back to the entry's balance. One that a CDP request uses
     * is not annulled.
     *
     * @return string its number
     *
     * @throws InvalidPaa
     */
    public function annul(int $id, AuditContext $audit): string
    {
        return $this->transaction(function () use ($id, $audit): string {
            $row = $this->active($id);
            (new SolicitudesCdpCertificado($this->connection))->assertNone($id, (string) $row['codigo']);
            Query::execute($this->connection, 'UPDATE inve_certificado_paa SET estado = ? WHERE id = ?', [CertificadoPaa::VOIDED, $id]);
            $this->record($audit, AuditAction::Annul, (string) $row['codigo'], new AuditDetail([
                ...self::context($row),
                'Valor certificado' => AuditDetail::amount((float) $row['valor_solicitado']),
                'Estado' => 'Activo → Anulado',
            ]));

            return (string) $row['codigo'];
        });
    }

    /**
     * The certificate's row, locked, when it is not annulled.
     *
     * @return array<string, mixed>
     *
     * @throws InvalidPaa
     */
    private function active(int $id): array
    {
        $row = Query::select($this->connection, 'SELECT * FROM inve_certificado_paa WHERE id = ? FOR UPDATE', [$id])[0] ?? throw new InvalidPaa('El certificado no existe.');

        return $row['estado'] === CertificadoPaa::VOIDED ? throw new InvalidPaa("El certificado {$row['codigo']} está anulado.") : $row;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, string>
     */
    private static function context(array $row): array
    {
        return ['Certificado' => (string) $row['codigo'], 'Vigencia' => (string) $row['vigencia'], 'PAA' => (string) $row['codigo_paa']];
    }

    private function record(AuditContext $audit, AuditAction $action, string $number, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, $number, $detail));
    }
}
