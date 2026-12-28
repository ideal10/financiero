<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CertificadoRetencion;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * Expide y anula los certificados de retención: `tesocertificados_retencion` y,
 * por documento, `tesocertificados_retencion_det`. Lo certificado se calcula
 * aquí, dentro de la transacción; del navegador solo llega qué certificar.
 *
 * Queda lo que se certificó, con el nombre del tercero de ese día: volver a
 * imprimirlo da lo mismo aunque después cambien las obligaciones.
 */
final class CertificadoRetencionRecorder
{
    public const string AUDIT_FUNCTION = 'Certificado de retención';

    public const string NOTHING_WITHHELD = 'No se le practicaron retenciones de ese tipo en esas fechas: no hay nada que certificar.';

    public const string NOT_ACTIVE = 'El certificado ya está anulado.';

    public function __construct(
        private readonly mysqli $connection,
        private readonly RetencionesReader $reader,
    ) {
    }

    /**
     * @param  float  $seenTotal  lo retenido que mostraba la pantalla
     * @param  string  $userDocument  quien lo expide
     * @return int el número del certificado
     *
     * @throws InvalidCertificadoRetencion si no hay retenciones, cambiaron desde que se mostraron o ya hay un certificado vigente igual
     */
    public function create(ConsultaRetenciones $request, float $seenTotal, string $userDocument, AuditContext $audit): int
    {
        return $this->atomically(function () use ($request, $seenTotal, $userDocument, $audit): int {
            $existing = $this->activeFor($request, lock: true);
            if ($existing !== null) {
                throw new InvalidCertificadoRetencion("El certificado {$existing} ya certifica lo mismo: ábralo para imprimirlo otra vez. Si las retenciones cambiaron, anúlelo y genere otro.");
            }
            $thirdParty = $this->reader->thirdParty($request->thirdParty);
            $withheld = $this->reader->read($request);
            if ($withheld->documents === []) {
                throw new InvalidCertificadoRetencion(self::NOTHING_WITHHELD);
            }
            if (abs($withheld->total() - $seenTotal) >= 0.01) {
                throw new InvalidCertificadoRetencion('Las retenciones cambiaron desde que las consultó: ahora suman $'.AuditDetail::amount($withheld->total()).'. Revíselas y genere otra vez.');
            }

            $number = $this->insert('tesocertificados_retencion', [
                'fecha' => substr($audit->recordedAt, 0, 10),
                'tipo' => $request->type->value,
                'tercero' => $request->thirdParty,
                'digito_verificacion' => $thirdParty->fields['verification_digit'],
                'nombre_tercero' => $thirdParty->name,
                'fecha_inicial' => $request->from,
                'fecha_final' => $request->until,
                'id_retencion' => $request->retention,
                'ciudad' => $this->reader->city(),
                'valor' => $withheld->total(),
                'estado' => 'S',
                'usuario' => $userDocument,
            ]);
            foreach ($withheld->documents as $document) {
                $this->insert('tesocertificados_retencion_det', [
                    'id_certificado' => $number,
                    'origen' => $document->source,
                    'documento' => $document->number,
                    'id_orden' => $document->order,
                    'fecha' => $document->date,
                    'concepto' => $document->concept,
                    'codigo' => $document->code,
                    'nombre' => $document->name,
                    'base' => $document->base,
                    'valor' => $document->value,
                ]);
            }

            $this->audit($audit, AuditAction::Create, $number, new AuditDetail(
                $this->auditedFields($number),
                ['Código', 'Retención', 'Base', 'Valor retenido'],
                array_map(static fn (array $line): array => [$line['code'], $line['name'], AuditDetail::amount($line['base']), AuditDetail::amount($line['value'])], $withheld->byRetention()),
            ));

            return $number;
        });
    }

    /**
     * Anula un certificado. No toca las retenciones, y se puede expedir otro igual.
     *
     * @throws InvalidCertificadoRetencion si no existe o ya está anulado
     */
    public function annul(int $number, AuditContext $audit): void
    {
        $this->atomically(function () use ($number, $audit): void {
            $row = Query::select($this->connection, 'SELECT estado FROM tesocertificados_retencion WHERE id_certificado = ? FOR UPDATE', [$number])[0]
                ?? throw new InvalidCertificadoRetencion("El certificado {$number} no existe.");
            if ($row['estado'] !== 'S') {
                throw new InvalidCertificadoRetencion(self::NOT_ACTIVE);
            }
            Query::execute($this->connection, "UPDATE tesocertificados_retencion SET estado = 'N' WHERE id_certificado = ?", [$number]);

            $this->audit($audit, AuditAction::Annul, $number, new AuditDetail($this->auditedFields($number) + ['Estado' => 'Vigente → Anulado']));
        });
    }

    /**
     * El certificado vigente de lo mismo (tercero, tipo, fechas y retención), o null.
     */
    public function activeFor(ConsultaRetenciones $request, bool $lock = false): ?int
    {
        $row = Query::select(
            $this->connection,
            "SELECT id_certificado FROM tesocertificados_retencion WHERE tercero = ? AND tipo = ? AND fecha_inicial = ? AND fecha_final = ? AND id_retencion = ? AND estado = 'S' LIMIT 1".($lock ? ' FOR UPDATE' : ''),
            [$request->thirdParty, $request->type->value, $request->from, $request->until, $request->retention],
        )[0] ?? null;

        return $row === null ? null : (int) $row['id_certificado'];
    }

    /**
     * @param  array<string, string|int|float>  $columns
     */
    private function insert(string $table, array $columns): int
    {
        Query::execute(
            $this->connection,
            "INSERT INTO {$table} (".implode(', ', array_keys($columns)).') VALUES ('.implode(', ', array_fill(0, count($columns), '?')).')',
            array_values($columns),
        );

        return (int) $this->connection->insert_id;
    }

    /**
     * Lo guardado, leído de la base, para la auditoría.
     *
     * @return array<string, string>
     */
    private function auditedFields(int $number): array
    {
        $row = Query::select($this->connection, 'SELECT * FROM tesocertificados_retencion WHERE id_certificado = ?', [$number])[0];

        return [
            'Certificado' => (string) $number,
            'Tercero' => $row['tercero'].' - '.$row['nombre_tercero'],
            'Tipo' => TipoRetencion::from((string) $row['tipo'])->label(),
            'Periodo' => $row['fecha_inicial'].' a '.$row['fecha_final'],
            'Retenciones' => (int) $row['id_retencion'] === 0 ? 'Todas las del tipo' : 'Solo una',
            'Total retenido' => AuditDetail::amount((float) $row['valor']),
        ];
    }

    private function audit(AuditContext $audit, AuditAction $action, int $number, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, (string) $number, $detail));
    }

    /**
     * @template T
     *
     * @param  callable(): T  $write
     * @return T
     */
    private function atomically(callable $write): mixed
    {
        $this->connection->begin_transaction();
        try {
            $result = $write();
            $this->connection->commit();

            return $result;
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
