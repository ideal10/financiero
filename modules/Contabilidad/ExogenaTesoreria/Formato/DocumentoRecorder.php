<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Formato;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\Contabilidad\ExogenaTesoreria\InvalidExogenaTesoreria;

/**
 * Saves a generated format (teso-exogena*.php) and the concept codes changed
 * in Ver (teso-verexogena*.php), the only data that page let change.
 *
 * As in the legacy screen, a line the detail table's primary key already has
 * is left out without stopping the save; the count is given back.
 */
final readonly class DocumentoRecorder
{
    private const int MAX_CODE = 5;

    private const int MAX_AUDITED_DOCUMENTS = 200;

    public function __construct(private Connection $db, private DocumentoRepository $repository, private GeneradorExogena $generator)
    {
    }

    /**
     * Generates the year's lines again and saves them with the concept codes
     * typed on the screen.
     *
     * @param  list<string>  $concepts  one per line, in the order shown
     * @return array{id: int, saved: int, skipped: int}
     *
     * @throws InvalidExogenaTesoreria
     */
    public function create(FormatoExogena $format, DocumentoForm $form, string $fingerprint, array $concepts, AuditContext $audit): array
    {
        if (! in_array($form->vigencia, $this->repository->openYears(), true)) {
            throw new InvalidExogenaTesoreria("La vigencia {$form->vigencia} no está abierta.");
        }

        return $this->db->transaction(function () use ($format, $form, $fingerprint, $concepts, $audit): array {
            $rows = $this->generator->rows($format, $form->vigencia);
            $this->assertUnchanged($rows, $fingerprint, $concepts, 'Los documentos de tesorería cambiaron desde que generó. Genere de nuevo.');

            $id = 1 + (int) $this->db->table($format->headerTable())->lockForUpdate()->max('id_exo');
            $this->db->table($format->headerTable())->insert(['id_exo' => $id, 'fecha' => $form->fecha, 'vigencia' => $form->vigencia, 'descripcion' => $form->descripcion, 'estado' => 'S']);

            $saved = 0;
            $totals = [];
            foreach ($rows as $index => $row) {
                $concept = $this->code($concepts[$index]);
                $inserted = $this->db->table($format->detailTable())->insertOrIgnore([
                    'id_exo' => $id,
                    'concepto' => $concept,
                    'id_egre' => $row->egreso,
                    'id_cxp' => $row->orden,
                    'fecha' => $row->fecha,
                    'tercero' => $row->tercero,
                    // A browser sent the line breaks of the legacy hidden fields as CR LF.
                    'detalle' => preg_replace('/\r\n|\r|\n/', "\r\n", $row->detalle),
                    // Every digit: a float bound as it is would be rounded to fourteen.
                    'valor' => json_encode($row->valor),
                    'retefte' => $row->retefte,
                    'reteiva' => $row->reteiva,
                    $format->sourceColumn() => $row->fuente,
                ] + ($format->hasPayrollType() ? ['tipo' => $row->tipo] : []));
                if ($inserted > 0) {
                    $saved++;
                    $totals[$concept] ??= [0, 0.0];
                    $totals[$concept][0]++;
                    $totals[$concept][1] += $row->valor;
                }
            }

            $lines = [];
            foreach ($totals as $concept => [$count, $value]) {
                $lines[] = [(string) $concept === '' ? AuditDetail::EMPTY : (string) $concept, (string) $count, AuditDetail::amount($value)];
            }
            $this->record($audit, AuditAction::Create, $format, $id, new AuditDetail([
                'Fecha' => $form->fecha,
                'Vigencia' => $form->vigencia,
                'Concepto' => $form->descripcion,
                'Líneas guardadas' => (string) $saved,
                'Líneas repetidas sin guardar' => (string) (count($rows) - $saved),
            ], ['Código', 'Líneas', 'Valor'], $lines));

            return ['id' => $id, 'saved' => $saved, 'skipped' => count($rows) - $saved];
        });
    }

    /**
     * Changes concept codes only: the rest of the document stays as it was,
     * its status included.
     *
     * @param  list<string>  $concepts  one per line, in the order Ver shows them
     * @return int how many lines changed
     *
     * @throws InvalidExogenaTesoreria
     */
    public function updateConcepts(FormatoExogena $format, int $id, string $fingerprint, array $concepts, AuditContext $audit): int
    {
        return $this->db->transaction(function () use ($format, $id, $fingerprint, $concepts, $audit): int {
            if ($this->db->table($format->headerTable())->where('id_exo', $id)->lockForUpdate()->first() === null) {
                throw new InvalidExogenaTesoreria('El documento no existe.');
            }
            $rows = $this->repository->rows($format, $id);
            $this->assertUnchanged($rows, $fingerprint, $concepts, 'El documento cambió mientras lo editaba. Ábralo de nuevo.');

            $changes = [];
            $count = 0;
            foreach ($rows as $index => $row) {
                $concept = $this->code($concepts[$index]);
                if ($concept === $row->concepto) {
                    continue;
                }
                $key = $row->id !== null ? ['id' => $row->id] : ['id_exo' => $id, 'concepto' => $row->concepto, 'id_egre' => $row->egreso, $format->sourceColumn() => $row->fuente] + ($format->hasPayrollType() ? ['tipo' => $row->tipo] : []);
                $this->db->table($format->detailTable())->where($key)->update(['concepto' => $concept]);
                $changes[$row->concepto.'|'.$concept][] = (string) $row->egreso;
                $count++;
            }

            if ($count > 0) {
                $lines = [];
                foreach ($changes as $key => $egresses) {
                    [$before, $after] = explode('|', (string) $key, 2);
                    $listed = implode(', ', array_slice($egresses, 0, self::MAX_AUDITED_DOCUMENTS));
                    $lines[] = [$before === '' ? AuditDetail::EMPTY : $before, $after === '' ? AuditDetail::EMPTY : $after, (string) count($egresses), count($egresses) > self::MAX_AUDITED_DOCUMENTS ? $listed.'…' : $listed];
                }
                $this->record($audit, AuditAction::Edit, $format, $id, new AuditDetail(['Líneas cambiadas' => (string) $count], ['Código antes', 'Código ahora', 'Líneas', 'Egresos'], $lines));
            }

            return $count;
        });
    }

    /**
     * @param  list<FilaExogena>  $rows
     * @param  list<string>  $concepts
     *
     * @throws InvalidExogenaTesoreria
     */
    private function assertUnchanged(array $rows, string $fingerprint, array $concepts, string $message): void
    {
        if (count($concepts) !== count($rows) || ! hash_equals(FilaExogena::fingerprint($rows), $fingerprint)) {
            throw new InvalidExogenaTesoreria($message);
        }
    }

    /**
     * @throws InvalidExogenaTesoreria
     */
    private function code(string $code): string
    {
        if (mb_strlen($code) > self::MAX_CODE) {
            throw new InvalidExogenaTesoreria("El código «{$code}» tiene más de ".self::MAX_CODE.' caracteres.');
        }

        return $code;
    }

    private function record(AuditContext $audit, AuditAction $action, FormatoExogena $format, int $id, AuditDetail $detail): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($audit, $action, 'Exógena Tesorería: '.$format->title(), (string) $id, $detail));
    }
}
