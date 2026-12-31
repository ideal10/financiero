<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use App\Storage\Disk;
use App\Storage\StorageException;
use Illuminate\Database\Connection;
use Modules\Contratacion\RegistroContrato\DocumentoContrato;
use Throwable;

/**
 * Registra y anula las novedades de un contrato, con su PDF. No cambia el
 * registro del contrato ni nada de Presupuesto. Una novedad no se edita: se
 * anula, con su motivo, y se registra otra.
 */
final readonly class NovedadRecorder
{
    public const string FUNCION = 'Seguimiento de contratos';

    public const int LARGO_MOTIVO = 500;

    public function __construct(private Connection $db, private Disk $disk)
    {
    }

    /**
     * @param  int  $id  el registro del contrato o el de una de sus adiciones
     * @param  array{name?: string, tmp_name?: string, error?: int, size?: int}|null  $pdf  lo de $_FILES
     * @return int el id de la novedad
     *
     * @throws InvalidNovedad
     */
    public function registrar(int $id, Novedad $novedad, ?array $pdf, AuditContext $auditoria, string $usuario): int
    {
        $this->exigirTabla();
        $principal = $this->contrato($id, $auditoria)->contrato->principal->id;
        $archivo = $this->guardarPdf($principal, $pdf);
        try {
            return $this->db->transaction(function () use ($principal, $novedad, $archivo, $auditoria, $usuario): int {
                $contrato = $this->bloquear($principal, $auditoria);
                $contrato->novedades->revisar($novedad, $contrato->contrato->principal->inicio, $contrato->contrato->terminacion(), substr($auditoria->recordedAt, 0, 10));
                $nueva = (int) $this->db->table(ContratosQuery::TABLA)->insertGetId($novedad->columnas() + [
                    'registro_id' => $principal,
                    'archivo' => $archivo,
                    'creado_por' => mb_substr($usuario, 0, 100),
                    'creado_en' => $auditoria->recordedAt,
                ]);
                $this->auditar($auditoria, AuditAction::Create, $contrato, $novedad, ['PDF' => $archivo === '' ? 'Sin archivo' : $archivo]);

                return $nueva;
            });
        } catch (Throwable $error) {
            $this->borrar($archivo);
            throw $error;
        }
    }

    /**
     * La deja en la lista como anulada; su PDF se conserva.
     *
     * @throws InvalidNovedad
     */
    public function anular(int $id, int $novedad, string $motivo, AuditContext $auditoria, string $usuario): void
    {
        $motivo = trim($motivo);
        if ($motivo === '') {
            throw new InvalidNovedad('Escriba el motivo.', 'motivo');
        }
        if (mb_strlen($motivo) > self::LARGO_MOTIVO) {
            throw new InvalidNovedad('El motivo no puede tener más de '.self::LARGO_MOTIVO.' caracteres.', 'motivo');
        }
        $this->exigirTabla();
        $principal = $this->contrato($id, $auditoria)->contrato->principal->id;
        $this->db->transaction(function () use ($principal, $novedad, $motivo, $auditoria, $usuario): void {
            $contrato = $this->bloquear($principal, $auditoria);
            $anulada = array_find($contrato->novedades->vigentes, static fn (Novedad $suya): bool => $suya->id === $novedad)
                ?? throw new InvalidNovedad('La novedad ya está anulada o no es de este contrato.');
            $contrato->novedades->revisarAnulacion($anulada);
            $this->db->table(ContratosQuery::TABLA)->where('id', $novedad)->update([
                'estado' => 'N',
                'anulado_por' => mb_substr($usuario, 0, 100),
                'anulado_en' => $auditoria->recordedAt,
                'motivo_anulacion' => $motivo,
            ]);
            $this->auditar($auditoria, AuditAction::Annul, $contrato, $anulada, ['Estado' => 'Vigente → Anulada', 'Motivo' => $motivo]);
        });
    }

    /**
     * @throws InvalidNovedad
     */
    private function contrato(int $id, AuditContext $auditoria): ContratoSeguido
    {
        return (new ContratosQuery($this->db))->delRegistro($id, substr($auditoria->recordedAt, 0, 10))
            ?? throw new InvalidNovedad('El contrato no existe o está anulado.');
    }

    /**
     * El contrato con su registro bloqueado, para que dos personas no registren a
     * la vez. El bloqueo es lo primero de la transacción: si leyera antes, no
     * vería lo que otra persona guardó mientras esperaba.
     *
     * @throws InvalidNovedad
     */
    private function bloquear(int $principal, AuditContext $auditoria): ContratoSeguido
    {
        $this->db->table('ccp_registro_contrato')->where('id', $principal)->lockForUpdate()->first(['id']);

        return $this->contrato($principal, $auditoria);
    }

    /**
     * @param  array<string, string>  $extra
     */
    private function auditar(AuditContext $auditoria, AuditAction $accion, ContratoSeguido $contrato, Novedad $novedad, array $extra): void
    {
        $principal = $contrato->contrato->principal;
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, self::FUNCION, $principal->codigo, new AuditDetail([
            'Contrato' => $contrato->contrato->numero().' de '.$principal->vigencia,
            'Novedad' => $novedad->tipo->nombre(),
            'Fecha' => Fecha::mostrar($novedad->fecha),
            ...$novedad->datos(),
            ...($novedad->descripcion === '' ? [] : ['Descripción' => $novedad->descripcion]),
            ...$extra,
        ])));
    }

    /**
     * @param  array{name?: string, tmp_name?: string, error?: int, size?: int}|null  $pdf
     * @return string el nombre con que quedó, o vacío si no se adjuntó
     */
    private function guardarPdf(int $id, ?array $pdf): string
    {
        if ($pdf === null || ($pdf['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return '';
        }
        if (strtolower(pathinfo((string) ($pdf['name'] ?? ''), PATHINFO_EXTENSION)) !== 'pdf') {
            throw new InvalidNovedad('El archivo debe ser un PDF.', 'pdf');
        }
        $archivo = 'novedad_'.$id.'_'.bin2hex(random_bytes(6)).'.pdf';
        try {
            $this->disk->storeUpload($pdf, DocumentoContrato::DIRECTORY, $archivo);
        } catch (StorageException) {
            throw new InvalidNovedad('No se pudo guardar el archivo.', 'pdf');
        }

        return $archivo;
    }

    private function borrar(string $archivo): void
    {
        if ($archivo !== '') {
            try {
                $this->disk->delete(DocumentoContrato::DIRECTORY.$archivo);
            } catch (StorageException) {
                // Queda un archivo suelto; el error que importa es el de guardar.
            }
        }
    }

    private function exigirTabla(): void
    {
        if (! $this->db->getSchemaBuilder()->hasTable(ContratosQuery::TABLA)) {
            throw new InvalidNovedad('Hay que actualizar la base de datos: cierre sesión y vuelva a ingresar.');
        }
    }
}
