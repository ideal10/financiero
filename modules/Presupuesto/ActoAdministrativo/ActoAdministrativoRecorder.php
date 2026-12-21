<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ActoAdministrativo;

use App\Audit\AuditAction;
use App\Audit\AuditDetail;
use App\Storage\Disk;
use App\Storage\StorageException;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\Cdp\AuditoriaCdpLog;
use Modules\Presupuesto\LiquidacionPresupuesto\CierrePresupuestoInicial;
use Throwable;

/**
 * Crea, edita y anula los actos administrativos del presupuesto
 * (`ccpetacuerdos`), con su documento, y audita cada acción, como lo hacían
 * guardar() y anular() de ActoAdministrativoController y
 * ActoAdministrativoModel para Presupuesto (tipo_acto_administrativo 1).
 *
 * Se conserva del código legacy, cada punto con su test:
 * - el número no puede estar en otro acto del mismo tipo y vigencia que no
 *   esté anulado ("El número ya existe, pruebe con otro.");
 * - un acto nuevo queda activo (`S`);
 * - una edición puede cambiar todos los campos, recalcula la vigencia con la
 *   fecha y conserva el documento si no se envía uno nuevo (el archivo
 *   anterior queda guardado);
 * - el documento va a la carpeta DIRECTORY de los uploads de la entidad como
 *   ptto_acto_administrativo_<24 hex>.<extensión>;
 * - no se anula un acto que use alguna modificación presupuestal (ver
 *   ModificacionesActoQuery); anular pone `estado` en N;
 * - la auditoría nombra el acto por su id, con la función "Acto Administrativo".
 *
 * Diferencias deliberadas, cada una con su test:
 * - solo se aceptan documentos (ver EXTENSIONS) y el nombre guardado lleva la
 *   extensión real (el legacy tomaba la segunda parte del nombre separada por
 *   puntos);
 * - el archivo se guarda antes de escribir la fila y se borra si la
 *   escritura falla, así que una carga fallida no guarda nada;
 * - `plan_acuerdo_id` se escribe en 0 al crear (el insert legacy lo omitía y
 *   una base en modo estricto lo rechaza);
 * - un acto anulado no se puede editar (la pantalla ocultaba el botón pero
 *   el servidor no lo revisaba), y solo se anula uno activo (la búsqueda
 *   mostraba el botón solo para esos);
 * - el acto que liquida un presupuesto inicial finalizado no se edita hasta
 *   quitar el finalizado (CierrePresupuestoInicial);
 * - cada entrada de auditoría lleva su detalle.
 */
final readonly class ActoAdministrativoRecorder
{
    /** Dónde se guardan los documentos dentro de los uploads de la entidad. */
    public const string DIRECTORY = 'assets/files/'; // @storage-path

    /** Las extensiones que puede tener un documento. */
    public const array EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'odt', 'ods'];

    /** `ccpet_funciones.nombre` del acto administrativo. */
    public const string FUNCTION = 'Acto Administrativo';

    public function __construct(private Connection $db, private Disk $disk, private ModificacionesActoQuery $modifications)
    {
    }

    /**
     * @param  array{name?: string, tmp_name?: string, error?: int, size?: int}|null  $file  la entrada de $_FILES del documento, si hay
     * @return int el id del acto (`id_acuerdo`), que recibe su vista
     *
     * @throws InvalidActoAdministrativo
     */
    public function create(NuevoActoAdministrativo $act, ?array $file, AuditoriaCdp $audit): int
    {
        $extension = $file === null ? null : self::extensionOf($file);

        return $this->db->transaction(function () use ($act, $file, $extension, $audit): int {
            $this->assertNumberFree($act, null);

            $stored = $this->store($file, $extension);
            try {
                $id = (int) $this->db->table('ccpetacuerdos')->insertGetId([
                    ...$this->row($act), 'estado' => ActoAdministrativo::ACTIVE, 'archivo' => $stored, 'plan_acuerdo_id' => 0,
                ], 'id_acuerdo');
                $this->log($audit, AuditAction::Create, 'Crear', $id, new AuditDetail($this->snapshot($id)));
            } catch (Throwable $e) {
                $this->discard($stored);

                throw $e;
            }

            return $id;
        });
    }

    /**
     * @param  array{name?: string, tmp_name?: string, error?: int, size?: int}|null  $file  un documento nuevo, si hay
     *
     * @throws InvalidActoAdministrativo
     */
    public function update(int $id, NuevoActoAdministrativo $act, ?array $file, AuditoriaCdp $audit): void
    {
        $extension = $file === null ? null : self::extensionOf($file);

        $this->db->transaction(function () use ($id, $act, $file, $extension, $audit): void {
            $current = $this->db->table('ccpetacuerdos')->where('id_acuerdo', $id)->lockForUpdate()->first();
            if ($current === null) {
                throw new InvalidActoAdministrativo("El acto administrativo {$id} no existe.");
            }
            if ((string) $current->estado === ActoAdministrativo::ANNULLED) {
                throw new InvalidActoAdministrativo('El acto administrativo está anulado: no se puede modificar.');
            }
            $vigenciaLiquidada = (new CierrePresupuestoInicial($this->db))->vigenciaDelActo($id);
            if ($vigenciaLiquidada !== null) {
                throw new InvalidActoAdministrativo("El acto liquida el presupuesto inicial de {$vigenciaLiquidada}, que está finalizado: para editarlo, quite el finalizado en Liquidación del presupuesto inicial.");
            }
            $this->assertNumberFree($act, $id);

            $before = $this->snapshot($id);
            $stored = $this->store($file, $extension);
            try {
                $this->db->table('ccpetacuerdos')->where('id_acuerdo', $id)->update([
                    ...$this->row($act), ...($stored === '' ? [] : ['archivo' => $stored]),
                ]);
                $this->log($audit, AuditAction::Edit, 'Editar', $id, AuditDetail::changes(['Id' => (string) $id], $before, $this->snapshot($id)));
            } catch (Throwable $e) {
                $this->discard($stored);

                throw $e;
            }
        });
    }

    /**
     * Por qué no se puede anular el acto, o null si se puede.
     */
    public function annulRefusal(int $id): ?string
    {
        $status = $this->db->table('ccpetacuerdos')->where('id_acuerdo', $id)->value('estado');
        if ($status === null) {
            return 'El acto administrativo que intenta anular no existe.';
        }
        if ((string) $status !== ActoAdministrativo::ACTIVE) {
            return 'Solo se puede anular un acto administrativo activo; este está '.mb_strtolower(ActoAdministrativo::STATUS_NAMES[(string) $status] ?? (string) $status).'.';
        }
        try {
            $modifications = $this->modifications->count($id);
        } catch (InvalidActoAdministrativo $e) {
            return $e->getMessage();
        }
        if ($modifications > 0) {
            return 'El acto administrativo ya tiene modificaciones, elimínelas antes de anular.';
        }

        return null;
    }

    /**
     * @throws InvalidActoAdministrativo
     */
    public function annul(int $id, AuditoriaCdp $audit): void
    {
        $this->db->transaction(function () use ($id, $audit): void {
            $this->db->table('ccpetacuerdos')->where('id_acuerdo', $id)->lockForUpdate()->value('estado');
            $refusal = $this->annulRefusal($id);
            if ($refusal !== null) {
                throw new InvalidActoAdministrativo($refusal);
            }
            $before = $this->snapshot($id);
            $this->db->table('ccpetacuerdos')->where('id_acuerdo', $id)->update(['estado' => ActoAdministrativo::ANNULLED]);
            $this->log($audit, AuditAction::Annul, 'Anular', $id, AuditDetail::changes(['Id' => (string) $id], $before, $this->snapshot($id)));
        });
    }

    /**
     * Los campos del acto como los muestra la auditoría, etiqueta => valor.
     *
     * @return array<string, string>
     */
    public function snapshot(int $id): array
    {
        $row = $this->db->table('ccpetacuerdos')->where('id_acuerdo', $id)->first();
        if ($row === null) {
            return [];
        }
        $act = ActoAdministrativo::fromRow($row);

        return [
            'Número' => (string) $act->number,
            'Fecha' => $act->date,
            'Vigencia' => $act->fiscalYear,
            'Tipo de acto' => $act->actTypeName(),
            'Tipo de acuerdo' => $act->agreementTypeName(),
            'Descripción' => $act->description,
            'Inicial' => AuditDetail::amount($act->initial),
            'Adición' => AuditDetail::amount($act->addition),
            'Reducción' => AuditDetail::amount($act->reduction),
            'Traslado' => AuditDetail::amount($act->transfer),
            'Documento' => $act->file,
            'Estado' => $act->statusName(),
        ];
    }

    /**
     * @param  array{name?: string, tmp_name?: string, error?: int, size?: int}  $file
     *
     * @throws InvalidActoAdministrativo
     */
    public static function extensionOf(array $file): string
    {
        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidActoAdministrativo('No se pudo recibir el documento, intente de nuevo.');
        }
        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (! in_array($extension, self::EXTENSIONS, true)) {
            throw new InvalidActoAdministrativo(
                'El documento debe ser un archivo '.strtoupper(implode(', ', self::EXTENSIONS)).'.',
                ['file' => ['Tipo de archivo no permitido.']],
            );
        }

        return $extension;
    }

    /**
     * @throws InvalidActoAdministrativo
     */
    private function assertNumberFree(NuevoActoAdministrativo $act, ?int $exceptId): void
    {
        $query = $this->db->table('ccpetacuerdos')
            ->where('consecutivo', $act->number)
            ->where('tipo_acto_adm', $act->actType->value)
            ->where('vigencia', $act->fiscalYear())
            ->where('estado', '!=', ActoAdministrativo::ANNULLED);
        if ($exceptId !== null) {
            $query->where('id_acuerdo', '!=', $exceptId);
        }
        if ($query->lockForUpdate()->exists()) {
            throw new InvalidActoAdministrativo('El número ya existe, pruebe con otro.', [
                'number' => ['Ya hay un acto '.mb_strtolower($act->actType->label()).' con el número '.$act->number.' en la vigencia '.$act->fiscalYear().'.'],
            ]);
        }
    }

    /**
     * @return array<string, int|float|string>
     */
    private function row(NuevoActoAdministrativo $act): array
    {
        return [
            'consecutivo' => $act->number, 'numero_acuerdo' => $act->description, 'fecha' => $act->date, 'vigencia' => $act->fiscalYear(),
            'valoradicion' => $act->addition, 'valorreduccion' => $act->reduction, 'valortraslado' => $act->transfer, 'valorinicial' => $act->initial,
            'tipo' => $act->agreementType->value, 'tipo_acto_adm' => $act->actType->value,
        ];
    }

    /**
     * @param  array{name?: string, tmp_name?: string, error?: int, size?: int}|null  $file
     * @return string el nombre guardado, '' sin archivo
     *
     * @throws InvalidActoAdministrativo
     */
    private function store(?array $file, ?string $extension): string
    {
        if ($file === null) {
            return '';
        }
        $stored = 'ptto_acto_administrativo_'.bin2hex(random_bytes(12)).'.'.$extension; // @storage-path
        try {
            $this->disk->storeUpload($file, self::DIRECTORY, $stored, overwrite: true);
        } catch (StorageException) {
            throw new InvalidActoAdministrativo('No se pudo guardar el documento, intente de nuevo.');
        }

        return $stored;
    }

    private function discard(string $stored): void
    {
        if ($stored === '') {
            return;
        }
        try {
            $this->disk->delete(self::DIRECTORY.$stored);
        } catch (StorageException) {
        }
    }

    private function log(AuditoriaCdp $audit, AuditAction $action, string $legacyAction, int $id, AuditDetail $detail): void
    {
        (new AuditoriaCdpLog($this->db, self::FUNCTION))->record($audit, $action, $legacyAction, $id, $detail);
    }
}
