<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

use App\Audit\AuditAction;
use App\Audit\AuditDetail;
use App\Storage\Disk;
use App\Storage\StorageException;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Cdp\AuditoriaCdp;

/**
 * The files attached to a contract registration
 * (`ccp_registro_contrato_documentos`, whose `codigo` holds the
 * registration's id), with their history: storing a new one in the
 * tenant's uploads, listing the active ones, deleting one (it is only
 * marked, the PDF stays) and restoring it, each audited in `auditoria`.
 *
 * A new file of a kind does not replace the previous one; a kind that keeps
 * one file shows the latest active one, one that takes many (see
 * DocumentoContrato::takesMany()) lists every active file with its name.
 * The history lists every file of each kind, newest first, with who
 * uploaded and deleted it and when.
 *
 * Kept from the legacy controller, with a test: the stage in `nombre_tipo`,
 * the kind in `tipo`, the file under informacion/proyectos/temp/.
 *
 * Deliberate differences, each with a test: only PDF files are accepted and
 * the stored name keeps the real extension; the row gets the next `id`
 * (the table does not number it); "Otro" and "Informes" take several named
 * files (`nombre`); deleting is reversible.
 *
 * A database whose migrations have not run yet (they run at login) lacks
 * the newer columns: the active files are still listed, and what needs a
 * missing column (a named file, deleting, restoring) is refused with a
 * message instead of failing the screen.
 */
final readonly class DocumentoContratoStore
{
    /** The longest name a file takes (`nombre`). */
    public const int NAME_LENGTH = 200;

    public const string ACTIVE = 'S';

    public const string DELETED = 'N';

    private const string NEEDS_LOGIN = 'hay que actualizar la base de datos: cierre sesión y vuelva a ingresar.';

    public function __construct(private Connection $db, private Disk $disk)
    {
    }

    /**
     * Stores the upload $file as the registration's $kind document.
     *
     * @param  array{name?: string, tmp_name?: string, error?: int, size?: int}  $file  one $_FILES entry
     * @param  int  $number  the registration's number, for the audit log
     * @param  string  $name  the name staff give it; required by a kind that takes many
     * @return string the stored file name
     *
     * @throws InvalidRegistroContrato
     */
    public function attach(int $registrationId, int $number, DocumentoContrato $kind, array $file, string $name, AuditoriaCdp $audit): string
    {
        $name = trim($name);
        $columns = $this->columns();
        if (strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION)) !== 'pdf') {
            throw new InvalidRegistroContrato("El archivo de \"{$kind->label()}\" debe ser un PDF.");
        }
        if ($kind->takesMany() && ! in_array('nombre', $columns, true)) {
            throw new InvalidRegistroContrato("Para guardar los archivos de \"{$kind->label()}\" con su nombre ".self::NEEDS_LOGIN);
        }
        if ($kind->takesMany() && $name === '') {
            throw new InvalidRegistroContrato("Cada archivo de \"{$kind->label()}\" necesita un nombre.");
        }
        if (mb_strlen($name) > self::NAME_LENGTH) {
            throw new InvalidRegistroContrato('El nombre de un archivo no puede tener más de '.self::NAME_LENGTH.' caracteres.');
        }

        $stored = $kind->filePrefix().'_'.$registrationId.'_'.bin2hex(random_bytes(6)).'.pdf';
        try {
            $this->disk->storeUpload($file, DocumentoContrato::DIRECTORY, $stored, overwrite: true);
        } catch (StorageException) {
            throw new InvalidRegistroContrato("No se pudo guardar el archivo de \"{$kind->label()}\".");
        }

        $this->db->transaction(function () use ($registrationId, $number, $kind, $stored, $name, $columns, $audit): void {
            $id = 1 + (int) $this->db->table('ccp_registro_contrato_documentos')->lockForUpdate()->max('id');
            $row = ['id' => $id, 'codigo' => $registrationId, 'nombre_tipo' => $kind->stage(), 'tipo' => $kind->kind(), 'ruta' => $stored];
            if (in_array('nombre', $columns, true)) {
                $row['nombre'] = $name;
            }
            if (in_array('subido_por', $columns, true)) {
                $row['subido_por'] = mb_substr($audit->userName, 0, 25);
                $row['subido_en'] = $audit->context->recordedAt;
            }
            $this->db->table('ccp_registro_contrato_documentos')->insert($row);
            $this->log($audit, AuditAction::Create, $number, 'Archivo subido', $kind, $name, $stored);
        });

        return $stored;
    }

    /**
     * Marks one of the registration's active files as deleted; the PDF
     * stays, so it can be restored. A kind that keeps one file then shows
     * the active one before it, if any.
     *
     * @param  string  $file  the stored file name, as files() lists it
     *
     * @throws InvalidRegistroContrato
     */
    public function detach(int $registrationId, int $number, string $file, AuditoriaCdp $audit): void
    {
        $this->changeState($registrationId, $number, $file, $audit, self::DELETED);
    }

    /**
     * Makes a deleted file active again.
     *
     * @throws InvalidRegistroContrato
     */
    public function restore(int $registrationId, int $number, string $file, AuditoriaCdp $audit): void
    {
        $this->changeState($registrationId, $number, $file, $audit, self::ACTIVE);
    }

    /**
     * The registration's active files by kind: the latest for a kind that
     * keeps one, every one (oldest first) for a kind that takes many. A file
     * without a name (the legacy screen gave none) is named after its kind.
     *
     * @return array<string, list<array{name: string, file: string, url: string|null}>> by DocumentoContrato value
     */
    public function files(int $registrationId): array
    {
        $files = [];
        foreach ($this->rowsByKind($registrationId) as $value => [$kind, $rows]) {
            $active = array_values(array_filter($rows, static fn (object $row): bool => ($row->estado ?? self::ACTIVE) === self::ACTIVE));
            if (! $kind->takesMany()) {
                $active = array_slice($active, -1);
            }
            if ($active !== []) {
                $files[$value] = array_map(fn (object $row): array => [
                    'name' => self::name($row, $kind),
                    'file' => (string) $row->ruta,
                    'url' => $this->url((string) $row->ruta),
                ], $active);
            }
        }

        return $files;
    }

    /**
     * Every file of each kind, newest first: who uploaded it and when (the
     * day only for files the legacy screen stored), whether the screen shows
     * it (a kind that keeps one shows its latest active file), its state, and
     * who deleted it and when.
     *
     * @return array<string, list<array{name: string, file: string, url: string|null, uploadedBy: string, uploadedOn: string, status: string, current: bool, deletedBy: string, deletedOn: string}>>
     */
    public function history(int $registrationId): array
    {
        $history = [];
        foreach ($this->rowsByKind($registrationId) as $value => [$kind, $rows]) {
            $activeIndexes = array_keys(array_filter($rows, static fn (object $row): bool => ($row->estado ?? self::ACTIVE) === self::ACTIVE));
            $shown = $kind->takesMany() ? $activeIndexes : array_slice($activeIndexes, -1);
            $entries = [];
            foreach ($rows as $index => $row) {
                $entries[] = [
                    'name' => self::name($row, $kind),
                    'file' => (string) $row->ruta,
                    'url' => $this->url((string) $row->ruta),
                    'uploadedBy' => (string) ($row->subido_por ?? ''),
                    'uploadedOn' => (string) ($row->subido_en ?? $row->fecha ?? ''),
                    'status' => (string) ($row->estado ?? self::ACTIVE),
                    'current' => in_array($index, $shown, true),
                    'deletedBy' => (string) ($row->eliminado_por ?? ''),
                    'deletedOn' => (string) ($row->eliminado_en ?? ''),
                ];
            }
            $history[$value] = array_reverse($entries);
        }

        return $history;
    }

    /**
     * @throws InvalidRegistroContrato
     */
    private function changeState(int $registrationId, int $number, string $file, AuditoriaCdp $audit, string $state): void
    {
        if (! in_array('estado', $this->columns(), true)) {
            throw new InvalidRegistroContrato('Para eliminar o restaurar archivos '.self::NEEDS_LOGIN);
        }

        $this->db->transaction(function () use ($registrationId, $number, $file, $audit, $state): void {
            $row = $this->db->table('ccp_registro_contrato_documentos')->where('codigo', $registrationId)->where('ruta', $file)->lockForUpdate()->first();
            if ($row === null) {
                throw new InvalidRegistroContrato('El archivo no existe en este registro.');
            }
            if ($row->estado === $state) {
                throw new InvalidRegistroContrato($state === self::DELETED ? 'El archivo ya está eliminado.' : 'El archivo no está eliminado.');
            }

            $deleting = $state === self::DELETED;
            $this->db->table('ccp_registro_contrato_documentos')->where('codigo', $registrationId)->where('ruta', $file)->update([
                'estado' => $state,
                'eliminado_por' => $deleting ? mb_substr($audit->userName, 0, 25) : '',
                'eliminado_en' => $deleting ? $audit->context->recordedAt : null,
            ]);
            $this->log($audit, $deleting ? AuditAction::Delete : AuditAction::Edit, $number, $deleting ? 'Archivo eliminado' : 'Archivo restaurado', self::kindOf($row), (string) ($row->nombre ?? ''), $file);
        });
    }

    /**
     * The registration's rows grouped by kind, oldest first.
     *
     * @return array<string, array{0: DocumentoContrato, 1: list<object>}>
     */
    private function rowsByKind(int $registrationId): array
    {
        $rows = $this->db->table('ccp_registro_contrato_documentos')->where('codigo', $registrationId)->orderBy('id')->get()->all();

        $grouped = [];
        foreach (DocumentoContrato::cases() as $kind) {
            $ofKind = array_values(array_filter($rows, static fn (object $row): bool => $row->nombre_tipo === $kind->stage() && $row->tipo === $kind->kind()));
            if ($ofKind !== []) {
                $grouped[$kind->value] = [$kind, $ofKind];
            }
        }

        return $grouped;
    }

    /**
     * One audit entry about a file, with its document, name and stored file,
     * under the registration's number.
     */
    private function log(AuditoriaCdp $audit, AuditAction $action, int $number, string $what, ?DocumentoContrato $kind, string $name, string $file): void
    {
        $context = $audit->context;
        if ($context->moduleId === 0) {
            return;
        }
        $detail = new AuditDetail(['Acción' => $what, 'Documento' => $kind?->label() ?? '', 'Nombre' => $name, 'Archivo' => $file], [], []);
        $this->db->table('auditoria')->insert([
            'modulo_id' => $context->moduleId, 'opcion_id' => $context->optionId, 'usuario_id' => $context->userId,
            'accion' => $action->value, 'ip' => $context->ipAddress, 'nombre_funcion' => ucfirst(strtolower(RegistroContratoRecorder::AUDIT_NAME)),
            'fecha' => $context->recordedAt, 'consecutivo' => (string) $number, 'detalle' => $detail->toJson(),
        ]);
    }

    private static function kindOf(object $row): ?DocumentoContrato
    {
        foreach (DocumentoContrato::cases() as $kind) {
            if ($row->nombre_tipo === $kind->stage() && $row->tipo === $kind->kind()) {
                return $kind;
            }
        }

        return null;
    }

    private static function name(object $row, DocumentoContrato $kind): string
    {
        $name = (string) ($row->nombre ?? '');

        return $name !== '' ? $name : $kind->label();
    }

    /**
     * The table's columns, which depend on the migrations that have run.
     *
     * @return list<string>
     */
    private function columns(): array
    {
        return $this->db->getSchemaBuilder()->getColumnListing('ccp_registro_contrato_documentos');
    }

    private function url(string $name): ?string
    {
        try {
            return $this->disk->url(DocumentoContrato::DIRECTORY.$name);
        } catch (StorageException) {
            return null;
        }
    }
}
