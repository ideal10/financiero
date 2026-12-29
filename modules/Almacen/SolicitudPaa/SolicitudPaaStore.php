<?php

declare(strict_types=1);

namespace Modules\Almacen\SolicitudPaa;

use App\Query;
use Modules\Almacen\Adquisiciones\DatosPaa;
use mysqli;

/**
 * Writes the requests' tables, inside the transaction its caller opened.
 */
final readonly class SolicitudPaaStore
{
    public function __construct(private mysqli $connection)
    {
    }

    /**
     * The request, read without locking: a recorder that needs its entry
     * locks the entry first and the request after it, always in that order,
     * so two of them never wait for each other.
     */
    public function find(int $id): ?SolicitudPaa
    {
        $row = Query::select($this->connection, 'SELECT * FROM inve_solicitud_paa WHERE id = ?', [$id])[0] ?? null;

        return $row === null ? null : SolicitudPaa::fromRow($row);
    }

    public function lock(int $id): ?SolicitudPaa
    {
        $row = Query::select($this->connection, 'SELECT * FROM inve_solicitud_paa WHERE id = ? FOR UPDATE', [$id])[0] ?? null;

        return $row === null ? null : SolicitudPaa::fromRow($row);
    }

    /**
     * @return list<string>
     */
    public function codes(int $id): array
    {
        return array_map(
            static fn (array $row): string => (string) $row['codigo'],
            Query::select($this->connection, 'SELECT codigo FROM inve_solicitud_paa_codigo WHERE solicitud_id = ? ORDER BY id', [$id]),
        );
    }

    public function proposal(SolicitudPaa $request): DatosModificacionPaa
    {
        $row = Query::select($this->connection, 'SELECT * FROM inve_solicitud_paa_cambio WHERE solicitud_id = ?', [$request->id])[0];

        return DatosModificacionPaa::fromRow($row, $this->codes($request->id), $request->reason);
    }

    /**
     * The number of another modification of the entry still open, or null.
     */
    public function openModification(int $planId, int $exceptId): ?string
    {
        $row = Query::select(
            $this->connection,
            "SELECT consecutivo FROM inve_solicitud_paa WHERE paa_id = ? AND tipo = ? AND estado IN ('P', 'D') AND id <> ? ORDER BY id LIMIT 1",
            [$planId, TipoSolicitudPaa::Modification->value, $exceptId],
        )[0] ?? null;

        return $row === null ? null : (string) $row['consecutivo'];
    }

    /**
     * A new pending request with the year's next number.
     *
     * @param  string  $createdAt  Y-m-d H:i:s
     * @return int its id
     */
    public function insert(string $fiscalYear, int $planId, int $userId, string $createdAt, DatosSolicitudCertificado|DatosModificacionPaa $data): int
    {
        $number = 1 + (int) (Query::select($this->connection, 'SELECT MAX(consecutivo) AS ultimo FROM inve_solicitud_paa WHERE vigencia = ? FOR UPDATE', [$fiscalYear])[0]['ultimo'] ?? 0);
        $type = $data instanceof DatosModificacionPaa ? TipoSolicitudPaa::Modification : TipoSolicitudPaa::Certificate;
        Query::execute(
            $this->connection,
            'INSERT INTO inve_solicitud_paa (vigencia, consecutivo, tipo, paa_id, estado, usuario_id, fecha_registro) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$fiscalYear, $number, $type->value, $planId, EstadoSolicitudPaa::Pending->value, $userId, $createdAt],
        );
        $id = (int) $this->connection->insert_id;
        $this->update($id, $data);

        return $id;
    }

    /**
     * Saves what it asks for; a returned request is pending again.
     */
    public function update(int $id, DatosSolicitudCertificado|DatosModificacionPaa $data): void
    {
        if ($data instanceof DatosModificacionPaa) {
            Query::execute($this->connection, 'UPDATE inve_solicitud_paa SET estado = ?, motivo = ? WHERE id = ?', [EstadoSolicitudPaa::Pending->value, $data->reason, $id]);
            $this->saveProposal($id, $data->entry);
            $codes = $data->entry->line->codes;
        } else {
            Query::execute(
                $this->connection,
                'UPDATE inve_solicitud_paa SET estado = ?, valor = ?, fecha_certificado = ?, informacion = ? WHERE id = ?',
                [EstadoSolicitudPaa::Pending->value, $data->value, $data->date, $data->complement, $id],
            );
            $codes = $data->codes;
        }

        Query::execute($this->connection, 'DELETE FROM inve_solicitud_paa_codigo WHERE solicitud_id = ?', [$id]);
        foreach ($codes as $code) {
            Query::execute($this->connection, 'INSERT INTO inve_solicitud_paa_codigo (solicitud_id, codigo) VALUES (?, ?)', [$id, $code]);
        }
    }

    public function saveEmployee(int $id, SolicitantePaa $employee): void
    {
        Query::execute(
            $this->connection,
            'UPDATE inve_solicitud_paa SET solicitante_documento = ?, solicitante_nombre = ?, solicitante_cargo_id = ?, solicitante_cargo = ? WHERE id = ?',
            [$employee->document, $employee->name, $employee->positionCode, $employee->position, $id],
        );
    }

    /**
     * What the reviewer decided.
     *
     * @param  string  $reviewedAt  Y-m-d H:i:s
     */
    public function review(int $id, EstadoSolicitudPaa $status, int $reviewerId, string $reviewedAt, string $remark, ?int $certificateId = null): void
    {
        Query::execute(
            $this->connection,
            'UPDATE inve_solicitud_paa SET estado = ?, revisor_id = ?, fecha_revision = ?, observacion = ?, certificado_id = ? WHERE id = ?',
            [$status->value, $reviewerId, $reviewedAt, $remark, $certificateId, $id],
        );
    }

    public function annul(int $id): void
    {
        Query::execute($this->connection, 'UPDATE inve_solicitud_paa SET estado = ? WHERE id = ?', [EstadoSolicitudPaa::Annulled->value, $id]);
    }

    /**
     * Keeps the entry as it is when its certificate is asked for.
     *
     * @param  array<string, mixed>  $row  of `contraplancompras`
     */
    public function keepRequested(int $id, array $row): void
    {
        Query::execute($this->connection, 'UPDATE inve_solicitud_paa SET paa_datos = ? WHERE id = ?', [self::json($row), $id]);
    }

    /**
     * Keeps how the entry was before the modification changed it.
     *
     * @param  array<string, mixed>  $row  of `contraplancompras`
     */
    public function keepPrevious(int $id, array $row): void
    {
        Query::execute($this->connection, 'UPDATE inve_solicitud_paa_cambio SET anterior = ? WHERE solicitud_id = ?', [self::json($row), $id]);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function json(array $row): string
    {
        return json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function saveProposal(int $id, DatosPaa $entry): void
    {
        $line = $entry->line;
        Query::execute(
            $this->connection,
            'REPLACE INTO inve_solicitud_paa_cambio (solicitud_id, fecharegistro, fechaestinicio, duracionest, dias, descripcion, modalidad, fuente, valortotalest, valorestvigactual,
                requierevigfut, estadovigfut, contacto_respon) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $id, $entry->registeredOn, $entry->startDate, $line->months, $line->days, $line->description, $line->method, $line->source, $line->total, $line->currentYear,
                $line->futureYears, $line->futureStatus, $line->responsible,
            ],
        );
    }
}
